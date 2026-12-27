<?php

declare(strict_types=1);

namespace UAMS_Shortcakes;

/**
 * Proxy handler for remote assets which need local headers to bypass CORS
 * restrictions. Used by the [pdf] shortcode.
 *
 * The handler answers only while the `uams_shortcodes_pdf_enable_cors_proxy`
 * filter enables the proxy, and only for a PDF on a host the
 * `uams_shortcodes_asset_proxy_allowed_hosts` filter allows. Without that
 * filter the list is the site's own hosts, so an external PDF needs the
 * host added before the proxy will fetch it.
 */
class Asset_Proxy
{
    /**
     * Largest PDF the proxy will relay, in bytes, before the
     * `uams_shortcodes_asset_proxy_max_bytes` filter.
     */
    // A class constant holds no line a test executes, so its two integer mutants are never covered;
    // AssetProxyTest pins the value at 20 MiB.
    // @pest-mutate-ignore: DecrementInteger
    // @pest-mutate-ignore: IncrementInteger
    public const DEFAULT_MAX_BYTES = 20971520;

    private static ?Asset_Proxy $instance = null;

    public static function get_instance(): Asset_Proxy
    {
        if (! isset(self::$instance)) {
            self::$instance = new Asset_Proxy;
            self::$instance->setup_actions();
        }

        return self::$instance;
    }

    private function setup_actions(): void
    {
        add_action('wp_ajax_uams_shortcodes_asset_proxy', $this->handle_asset_proxy(...));
        add_action('wp_ajax_nopriv_uams_shortcodes_asset_proxy', $this->handle_asset_proxy(...));
    }

    /**
     * Whether the [pdf] shortcode's CORS proxy option is enabled.
     *
     * The same filter adds the option to the shortcode UI; see PDF::get_shortcode_ui_args().
     */
    public static function is_enabled(): bool
    {
        // @pest-mutate-ignore: RemoveBooleanCast
        return (bool) apply_filters('uams_shortcodes_pdf_enable_cors_proxy', false);
    }

    /**
     * Hosts the proxy may fetch from, lowercased.
     *
     * @return list<string>
     */
    public static function allowed_hosts(): array
    {
        $hosts = [];

        $upload_dir = wp_get_upload_dir();

        // @pest-mutate-ignore: EmptyStringToNotEmpty
        $baseurl = $upload_dir['baseurl'] ?? '';

        foreach ([home_url(), site_url(), $baseurl] as $url) {
            // @codingStandardsIgnoreStart
            // @pest-mutate-ignore: RemoveStringCast
            $host = parse_url((string) $url, PHP_URL_HOST);
            // @codingStandardsIgnoreEnd
            // @pest-mutate-ignore: EmptyStringToNotEmpty
            if (is_string($host) && $host !== '') {
                $hosts[] = strtolower($host);
            }
        }

        /*
         * Filter the hosts the asset proxy will fetch a PDF from.
         *
         * Defaults to the hosts of the site, home and uploads URLs. Add the
         * host of any external PDF the [pdf] shortcode should proxy.
         *
         * @param list<string> Hostnames, compared case-insensitively.
         */
        $hosts = apply_filters('uams_shortcodes_asset_proxy_allowed_hosts', array_values(array_unique($hosts)));

        if (! is_array($hosts)) {
            return [];
        }

        return array_values(array_map(strtolower(...), array_filter($hosts, is_string(...))));
    }

    /**
     * Whether a URL is one the proxy may fetch: http or https, no credentials,
     * a .pdf path and a host on the allowed list.
     */
    public static function is_allowed_url(string $url): bool
    {
        // @codingStandardsIgnoreStart
        $parts = parse_url($url);
        // @codingStandardsIgnoreEnd

        if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }

        if (! in_array(strtolower($parts['scheme']), ['http', 'https'], true)) {
            return false;
        }

        // @pest-mutate-ignore: EmptyStringToNotEmpty
        if (strtolower(pathinfo($parts['path'] ?? '', PATHINFO_EXTENSION)) !== 'pdf') {
            return false;
        }

        return in_array(strtolower($parts['host']), self::allowed_hosts(), true);
    }

    /**
     * Fetch an allowed PDF, or null when the URL is not allowed, the request
     * fails, the response is not a PDF or the body is over the size cap.
     */
    public function fetch_asset(string $url): ?string
    {
        if (! self::is_allowed_url($url)) {
            return null;
        }

        /*
         * Filter the largest PDF the asset proxy will relay, in bytes.
         *
         * @param int Size cap, 20 MiB by default.
         */
        $max_bytes = (int) apply_filters('uams_shortcodes_asset_proxy_max_bytes', self::DEFAULT_MAX_BYTES);

        /*
         * Filter the request arguments for the asset proxy.
         *
         * Can be used to increase or decrease the timeout at which point the
         * server will stop loading the CORS asset proxy. The request is made
         * with wp_safe_remote_get(), so unsafe URLs are rejected whatever the
         * arguments say.
         *
         * @param array Arguments for wp_safe_remote_get()
         */
        $args = apply_filters(
            'uams_shortcodes_asset_proxy_request_args',
            [
                'timeout' => 5,     // Hang up if PDF takes more than 5 seconds to transfer
                'redirection' => 0, // A redirect could leave the allowed hosts
                'limit_response_size' => $max_bytes + 1, // One byte over the cap marks a truncated body
            ]
        );

        $response = wp_safe_remote_get($url, $args);

        if (is_wp_error($response) || (int) wp_remote_retrieve_response_code($response) !== 200) {
            return null;
        }

        $content_type = wp_remote_retrieve_header($response, 'content-type');
        if (is_array($content_type)) {
            $content_type = reset($content_type);
        }

        // @pest-mutate-ignore: RemoveStringCast
        if (strtolower(trim(explode(';', (string) $content_type)[0])) !== 'application/pdf') {
            return null;
        }

        $body = wp_remote_retrieve_body($response);

        if ($body === '' || strlen($body) > $max_bytes) {
            return null;
        }

        return $body;
    }

    /**
     * The response to a proxy request: a status, the header lines to send and the body.
     *
     * A request is refused with 403 without a valid nonce for the URL, with the proxy
     * disabled or for a URL that is not allowed, and with 502 when the fetch fails.
     *
     * @param  array<string, mixed>  $request  The request parameters, as in $_REQUEST
     * @return array{status: int, headers: list<string>, body: string}
     */
    public function proxy_response(array $request): array
    {
        $asset_url = isset($request['url']) && is_string($request['url']) ? wp_unslash($request['url']) : '';
        $security_check = isset($request['_nonce']) && is_string($request['_nonce']) ? wp_unslash($request['_nonce']) : '';

        if ($asset_url === '' || ! wp_verify_nonce($security_check, 'asset-proxy-'.$asset_url)) {
            return self::empty_response(403);
        }

        if (! self::is_enabled() || ! self::is_allowed_url($asset_url)) {
            return self::empty_response(403);
        }

        $body = $this->fetch_asset($asset_url);

        if ($body === null) {
            return self::empty_response(502);
        }

        // Only these headers are sent; nothing from the upstream response is forwarded.
        return [
            'status' => 200,
            'headers' => [
                'Content-Type: application/pdf',
                'Content-Length: '.strlen($body),
                'X-Content-Type-Options: nosniff',
            ],
            'body' => $body,
        ];
    }

    /**
     * A response with a status and nothing to send.
     *
     * @return array{status: int, headers: list<string>, body: string}
     */
    private static function empty_response(int $status): array
    {
        return ['status' => $status, 'headers' => [], 'body' => ''];
    }

    public function handle_asset_proxy(): void
    {
        $response = $this->proxy_response($_REQUEST);

        // The calls below send the response and the request ends in exit, so no test can run them.
        // The marker sits inside the call: after its semicolon it would also cover the loop below.
        // owner: @joshdaugherty, review: 2027-01-27
        status_header( // @pest-mutate-ignore: RemoveFunctionCall
            $response['status']
        );

        foreach ($response['headers'] as $line) { // @pest-mutate-ignore: ForeachEmptyIterable
            header($line); // @pest-mutate-ignore: RemoveFunctionCall
        }

        echo $response['body'];

        exit;
    }
}

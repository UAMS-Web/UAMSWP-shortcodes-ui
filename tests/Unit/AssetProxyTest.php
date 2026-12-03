<?php

/**
 * Asset_Proxy: the singleton, the AJAX hooks it registers, the URL allow list
 * and the fetch that relays a PDF.
 *
 * handle_asset_proxy() ends every path in exit, so it cannot run inside the
 * test process; the coverage ticket records that remainder.
 *
 * @see inc/class-asset-proxy.php
 */

declare(strict_types=1);

use Brain\Monkey\Functions;
use UAMS_Shortcakes\Asset_Proxy;

use function Brain\Monkey\Functions\stubs;
use function Brain\Monkey\Functions\when;

/**
 * Stand-in for WP_Error so is_wp_error() can tell a failed request apart.
 */
class Asset_Proxy_WP_Error_Stub {}

beforeEach(function (): void {
    require_once dirname(__DIR__, 2).'/inc/class-asset-proxy.php';
    // Another test file may have created the singleton; forget it so each test registers its own hooks.
    (new ReflectionProperty(Asset_Proxy::class, 'instance'))->setValue(null, null);
    when('add_action')->justReturn(true);
    stubs([
        'home_url' => 'https://www.example.test/',
        'site_url' => 'https://Example.test/wp',
        'wp_get_upload_dir' => ['baseurl' => 'https://files.example.test/uploads'],
        'apply_filters' => fn ($tag, $value) => $value,
        'wp_unslash' => fn ($value) => $value,
    ]);
    when('is_wp_error')->alias(fn ($thing): bool => $thing instanceof Asset_Proxy_WP_Error_Stub);
});

/**
 * Answer the given filters with fixed values and every other one with its input.
 *
 * @param  array<string, mixed>  $values  Filter tag to the value it returns
 */
function assetProxyFilters(array $values): void
{
    when('apply_filters')->alias(fn ($tag, $value) => array_key_exists($tag, $values) ? $values[$tag] : $value);
}

/**
 * A response array in the shape wp_safe_remote_get() returns, read by the retrieve stubs.
 *
 * @return array<string, mixed>
 */
function assetProxyResponse(int $code = 200, string|array $content_type = 'application/pdf', string $body = '%PDF-1.7'): array
{
    stubs([
        'wp_remote_retrieve_response_code' => fn ($response) => $response['code'],
        'wp_remote_retrieve_header' => fn ($response, $header) => $response['headers'][$header] ?? '',
        'wp_remote_retrieve_body' => fn ($response) => $response['body'],
    ]);

    return ['code' => $code, 'headers' => ['content-type' => $content_type], 'body' => $body];
}

it('registers the proxy for logged-in and logged-out requests once', function (): void {
    $hooks = [];
    when('add_action')->alias(function (string $hook) use (&$hooks): void {
        $hooks[] = $hook;
    });

    $first = Asset_Proxy::get_instance();

    expect(Asset_Proxy::get_instance())->toBe($first)
        ->and($hooks)->toBe(['wp_ajax_uams_shortcodes_asset_proxy', 'wp_ajax_nopriv_uams_shortcodes_asset_proxy']);
});

it('is disabled until the CORS proxy filter enables it', function (): void {
    expect(Asset_Proxy::is_enabled())->toBeFalse();

    assetProxyFilters(['uams_shortcodes_pdf_enable_cors_proxy' => true]);

    expect(Asset_Proxy::is_enabled())->toBeTrue();
});

it('reports a boolean for a filter that returns a truthy or falsy value that is not one', function (): void {
    assetProxyFilters(['uams_shortcodes_pdf_enable_cors_proxy' => '1']);
    expect(Asset_Proxy::is_enabled())->toBeTrue();

    assetProxyFilters(['uams_shortcodes_pdf_enable_cors_proxy' => '']);
    expect(Asset_Proxy::is_enabled())->toBeFalse();
});

it('allows the home, site and uploads hosts by default, lowercased and deduplicated', function (): void {
    expect(Asset_Proxy::allowed_hosts())->toBe(['www.example.test', 'example.test', 'files.example.test']);
});

it('lets the allowed hosts filter replace the list and drops entries that are not strings', function (): void {
    assetProxyFilters(['uams_shortcodes_asset_proxy_allowed_hosts' => ['CDN.example.org', 42, null]]);

    expect(Asset_Proxy::allowed_hosts())->toBe(['cdn.example.org']);
});

it('allows no host when the filter returns something other than a list', function (): void {
    assetProxyFilters(['uams_shortcodes_asset_proxy_allowed_hosts' => 'cdn.example.org']);

    expect(Asset_Proxy::allowed_hosts())->toBe([])
        ->and(Asset_Proxy::is_allowed_url('https://cdn.example.org/a.pdf'))->toBeFalse();
});

it('allows an http or https PDF on an allowed host, whatever the case', function (string $url): void {
    expect(Asset_Proxy::is_allowed_url($url))->toBeTrue();
})->with([
    'https://www.example.test/a.pdf',
    'http://example.test/dir/b.PDF',
    'HTTPS://FILES.EXAMPLE.TEST/uploads/2026/c.pdf?v=2#page=3',
]);

it('rejects a URL off the allowed hosts, with credentials, with another scheme or without a .pdf path', function (string $url): void {
    expect(Asset_Proxy::is_allowed_url($url))->toBeFalse();
})->with([
    'https://other.test/a.pdf',
    'https://www.example.test.evil.test/a.pdf',
    'https://user:pass@www.example.test/a.pdf',
    'https://user@www.example.test/a.pdf',
    'ftp://www.example.test/a.pdf',
    'file:///etc/passwd.pdf',
    '//www.example.test/a.pdf',
    'https://www.example.test/a.txt',
    'https://www.example.test/',
    'https://www.example.test/a.pdf.exe',
    'www.example.test/a.pdf',
    '',
]);

it('does not request a URL that is not allowed', function (): void {
    Functions\expect('wp_safe_remote_get')->never();

    expect(Asset_Proxy::get_instance()->fetch_asset('https://other.test/a.pdf'))->toBeNull();
});

it('fetches an allowed PDF with wp_safe_remote_get, no redirects and a size limit one byte over the cap', function (): void {
    $response = assetProxyResponse();
    Functions\expect('wp_safe_remote_get')->once()->with('https://www.example.test/a.pdf', [
        'timeout' => 5,
        'redirection' => 0,
        'limit_response_size' => Asset_Proxy::DEFAULT_MAX_BYTES + 1,
    ])->andReturn($response);

    expect(Asset_Proxy::get_instance()->fetch_asset('https://www.example.test/a.pdf'))->toBe('%PDF-1.7');
});

it('lets the request arguments filter change the request', function (): void {
    $response = assetProxyResponse();
    assetProxyFilters(['uams_shortcodes_asset_proxy_request_args' => ['timeout' => 30]]);
    Functions\expect('wp_safe_remote_get')->once()->with('https://www.example.test/a.pdf', ['timeout' => 30])->andReturn($response);

    expect(Asset_Proxy::get_instance()->fetch_asset('https://www.example.test/a.pdf'))->toBe('%PDF-1.7');
});

it('returns null when the request fails', function (): void {
    assetProxyResponse();
    when('wp_safe_remote_get')->justReturn(new Asset_Proxy_WP_Error_Stub);

    expect(Asset_Proxy::get_instance()->fetch_asset('https://www.example.test/a.pdf'))->toBeNull();
});

it('returns null for a response that is not 200', function (): void {
    when('wp_safe_remote_get')->justReturn(assetProxyResponse(302));

    expect(Asset_Proxy::get_instance()->fetch_asset('https://www.example.test/a.pdf'))->toBeNull();
});

it('returns null for a response that is not a PDF', function (string|array $content_type): void {
    when('wp_safe_remote_get')->justReturn(assetProxyResponse(200, $content_type));

    expect(Asset_Proxy::get_instance()->fetch_asset('https://www.example.test/a.pdf'))->toBeNull();
})->with([
    'text/html; charset=utf-8',
    'application/octet-stream',
    '',
    [['text/html', 'application/pdf']],
]);

it('accepts a PDF content type with parameters or in another case, and the first of repeated headers', function (string|array $content_type): void {
    when('wp_safe_remote_get')->justReturn(assetProxyResponse(200, $content_type));

    expect(Asset_Proxy::get_instance()->fetch_asset('https://www.example.test/a.pdf'))->toBe('%PDF-1.7');
})->with([
    'application/pdf',
    'Application/PDF; charset=binary',
    ' application/pdf ',
    [['application/pdf', 'text/html']],
]);

it('returns null for an empty body', function (): void {
    when('wp_safe_remote_get')->justReturn(assetProxyResponse(200, 'application/pdf', ''));

    expect(Asset_Proxy::get_instance()->fetch_asset('https://www.example.test/a.pdf'))->toBeNull();
});

it('returns null for a body over the size cap and the body at the cap', function (): void {
    assetProxyFilters(['uams_shortcodes_asset_proxy_max_bytes' => 8]);
    when('wp_safe_remote_get')->justReturn(assetProxyResponse(200, 'application/pdf', '%PDF-1.7x'));

    expect(Asset_Proxy::get_instance()->fetch_asset('https://www.example.test/a.pdf'))->toBeNull();

    when('wp_safe_remote_get')->justReturn(assetProxyResponse(200, 'application/pdf', '%PDF-1.7'));

    expect(Asset_Proxy::get_instance()->fetch_asset('https://www.example.test/a.pdf'))->toBe('%PDF-1.7');
});

it('hands the allowed hosts filter a lowercased, deduplicated, reindexed list', function (): void {
    $received = null;
    stubs([
        'home_url' => 'https://A.test/',
        'site_url' => 'https://a.test/wp',
        'wp_get_upload_dir' => ['baseurl' => 'https://B.test/uploads'],
    ]);
    when('apply_filters')->alias(function ($tag, $value) use (&$received) {
        if ($tag === 'uams_shortcodes_asset_proxy_allowed_hosts') {
            $received = $value;
        }

        return $value;
    });

    Asset_Proxy::allowed_hosts();

    expect($received)->toBe(['a.test', 'b.test']);
});

it('leaves a URL without a host out of the allowed hosts', function (): void {
    stubs(['site_url' => '/wp', 'wp_get_upload_dir' => []]);

    expect(Asset_Proxy::allowed_hosts())->toBe(['www.example.test']);
});

it('returns the filtered allowed hosts lowercased and reindexed', function (): void {
    assetProxyFilters(['uams_shortcodes_asset_proxy_allowed_hosts' => [3 => 'A.test', 7 => 'B.test']]);

    expect(Asset_Proxy::allowed_hosts())->toBe(['a.test', 'b.test']);
});

it('casts the size cap to an integer before using it', function (): void {
    $args = null;
    when('apply_filters')->alias(function ($tag, $value) use (&$args) {
        if ($tag === 'uams_shortcodes_asset_proxy_max_bytes') {
            return 8.9;
        }

        if ($tag === 'uams_shortcodes_asset_proxy_request_args') {
            $args = $value;
        }

        return $value;
    });
    when('wp_safe_remote_get')->justReturn(assetProxyResponse());

    Asset_Proxy::get_instance()->fetch_asset('https://www.example.test/a.pdf');

    expect($args['limit_response_size'])->toBe(9);
});

it('accepts a response code that arrives as a string', function (): void {
    $response = assetProxyResponse();
    $response['code'] = '200';
    when('wp_safe_remote_get')->justReturn($response);

    expect(Asset_Proxy::get_instance()->fetch_asset('https://www.example.test/a.pdf'))->toBe('%PDF-1.7');
});

it('caps the relayed PDF at 20 MiB by default', function (): void {
    expect(Asset_Proxy::DEFAULT_MAX_BYTES)->toBe(20 * 1024 * 1024);
});

/**
 * The refusal the proxy returns: a status with nothing to send.
 *
 * @return array{status: int, headers: list<string>, body: string}
 */
function assetProxyRefusal(int $status): array
{
    return ['status' => $status, 'headers' => [], 'body' => ''];
}

it('refuses a request with no URL without checking a nonce', function (array $request): void {
    Functions\expect('wp_verify_nonce')->never();

    expect(Asset_Proxy::get_instance()->proxy_response($request))->toBe(assetProxyRefusal(403));
})->with([
    'no url' => [['_nonce' => 'n']],
    'url that is not a string' => [['url' => ['x.pdf'], '_nonce' => 'n']],
    'empty url' => [['url' => '', '_nonce' => 'n']],
]);

it('checks the nonce for the URL, and checks an empty one when none was sent', function (array $request, string $nonce): void {
    Functions\expect('wp_verify_nonce')->once()->with($nonce, 'asset-proxy-https://www.example.test/a.pdf')->andReturn(false);
    // Everything else would allow the request, so only the nonce can refuse it.
    assetProxyFilters(['uams_shortcodes_pdf_enable_cors_proxy' => true]);
    when('wp_safe_remote_get')->justReturn(assetProxyResponse());

    expect(Asset_Proxy::get_instance()->proxy_response($request))->toBe(assetProxyRefusal(403));
})->with([
    'nonce sent' => [['url' => 'https://www.example.test/a.pdf', '_nonce' => 'abc'], 'abc'],
    'no nonce' => [['url' => 'https://www.example.test/a.pdf'], ''],
    'nonce that is not a string' => [['url' => 'https://www.example.test/a.pdf', '_nonce' => ['abc']], ''],
]);

it('unslashes the URL and the nonce before using them', function (): void {
    when('wp_unslash')->alias(fn ($value): string|array => str_replace('!', '', $value));
    Functions\expect('wp_verify_nonce')->once()->with('abc', 'asset-proxy-https://www.example.test/a.pdf')->andReturn(false);

    Asset_Proxy::get_instance()->proxy_response(['url' => 'https://www.example.test/a.pdf!', '_nonce' => 'a!bc']);
});

it('refuses a request when the proxy is disabled or the URL is not allowed', function (bool $enabled, string $url): void {
    when('wp_verify_nonce')->justReturn(1);
    assetProxyFilters(['uams_shortcodes_pdf_enable_cors_proxy' => $enabled]);
    Functions\expect('wp_safe_remote_get')->never();

    expect(Asset_Proxy::get_instance()->proxy_response(['url' => $url, '_nonce' => 'n']))->toBe(assetProxyRefusal(403));
})->with([
    'disabled' => [false, 'https://www.example.test/a.pdf'],
    'host not allowed' => [true, 'https://other.test/a.pdf'],
    'not a pdf' => [true, 'https://www.example.test/a.txt'],
]);

it('answers 502 when the fetch fails', function (): void {
    when('wp_verify_nonce')->justReturn(1);
    assetProxyFilters(['uams_shortcodes_pdf_enable_cors_proxy' => true]);
    when('wp_safe_remote_get')->justReturn(new Asset_Proxy_WP_Error_Stub);

    expect(Asset_Proxy::get_instance()->proxy_response(['url' => 'https://www.example.test/a.pdf', '_nonce' => 'n']))->toBe(assetProxyRefusal(502));
});

it('relays an allowed PDF with only the three headers the proxy sets', function (): void {
    when('wp_verify_nonce')->justReturn(1);
    assetProxyFilters(['uams_shortcodes_pdf_enable_cors_proxy' => true]);
    when('wp_safe_remote_get')->justReturn(assetProxyResponse(200, 'application/pdf', '%PDF-1.7 body'));

    expect(Asset_Proxy::get_instance()->proxy_response(['url' => 'https://www.example.test/a.pdf', '_nonce' => 'n']))->toBe([
        'status' => 200,
        'headers' => [
            'Content-Type: application/pdf',
            'Content-Length: 13',
            'X-Content-Type-Options: nosniff',
        ],
        'body' => '%PDF-1.7 body',
    ]);
});

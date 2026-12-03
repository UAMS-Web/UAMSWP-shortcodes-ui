<?php

declare(strict_types=1);

namespace UAMS_Shortcakes\Shortcodes;

class GoogleDocs extends Shortcode
{
    /**
     * The hosts a source URL may point at.
     *
     * @return list<string>
     */
    private static function valid_hosts(): array
    {
        return ['docs.google.com', 'www.google.com'];
    }

    public static function get_shortcode_ui_args(): array
    {
        return [
            'label' => esc_html__('Google Docs', 'uams_shortcodes'),
            'listItemImage' => '<img src="'.esc_url(UAMS_SHORTCAKES_URL_ROOT.'assets/images/svg/icon-googledocs.svg').'" />',
            'attrs' => [
                [
                    'label' => esc_html__('URL', 'uams_shortcodes'),
                    'attr' => 'url',
                    'type' => 'text',
                    'description' => esc_html__('Full document URL', 'uams_shortcodes'),
                ],
                [
                    'label' => esc_html__('Height', 'uams_shortcodes'),
                    'attr' => 'height',
                    'type' => 'number',
                    'description' => esc_html__('Pixel height of the iframe.', 'uams_shortcodes'),
                ],
                [
                    'label' => esc_html__('Width', 'uams_shortcodes'),
                    'attr' => 'width',
                    'type' => 'number',
                    'description' => esc_html__('Pixel width of the iframe.', 'uams_shortcodes'),
                ],
                [
                    'label' => esc_html__('Disable Responsiveness', 'uams_shortcodes'),
                    'attr' => 'disableresponsiveness',
                    'type' => 'checkbox',
                    'description' => esc_html__('By default, height/width ratio of the embedded document will be maintained regardless of container width. Check this to keep constant height/width.', 'uams_shortcodes'),
                ],

                /* Options specific to "spreadsheet" document type */
                [
                    'label' => esc_html__('Display spreadsheet header rows?', 'uams_shortcodes'),
                    'attr' => 'headers',
                    'type' => 'checkbox',
                ],

                /* Options specific to "presentation" document type */
                [
                    'label' => esc_html__('Autostart?', 'uams_shortcodes'),
                    'attr' => 'start',
                    'type' => 'checkbox',
                ],
                [
                    'label' => esc_html__('Loop?', 'uams_shortcodes'),
                    'attr' => 'loop',
                    'type' => 'checkbox',
                ],
                [
                    'label' => esc_html__('Delay between slides (ms)', 'uams_shortcodes'),
                    'attr' => 'delayms',
                    'type' => 'number',
                    'default' => 3000,
                ],
            ],
        ];
    }

    public static function reversal($content)
    {
        $iframes = self::parse_iframes($content);
        if ($iframes) {
            $replacements = [];
            foreach ($iframes as $iframe) {
                if (! in_array(self::parse_url($iframe->attrs['src'], PHP_URL_HOST), self::valid_hosts(), true)) {
                    continue;
                }

                $parsed_from_url = self::parse_from_url($iframe->attrs['src']);
                if (! $parsed_from_url) {
                    continue;
                }

                switch ($parsed_from_url['doc_type']) {
                    // @pest-mutate-ignore: BreakToContinue
                    case 'document':
                        $replacement_url = 'https://docs.google.com/document/d/'.$parsed_from_url['embed_id'];
                        $replacements[$iframe->original] = '['.self::get_shortcode_tag().
                            ' url="'.esc_url_raw($replacement_url).'"'.
                            (! empty($iframe->attrs['height']) ? ' height='.intval($iframe->attrs['height']) : '').
                            (! empty($iframe->attrs['width']) ? ' width='.intval($iframe->attrs['width']) : '').
                            ']';
                        break;
                    case 'spreadsheet':
                        // @pest-mutate-ignore: BreakToContinue
                    case 'spreadsheets':
                        parse_str(html_entity_decode($parsed_from_url['query_string']), $query_vars);
                        $replacement_url = 'https://docs.google.com/spreadsheets/d/'.$parsed_from_url['embed_id'];
                        $replacements[$iframe->original] = '['.self::get_shortcode_tag().
                            ' url="'.esc_url_raw($replacement_url).'"'.
                            (! empty($iframe->attrs['height']) ? ' height='.intval($iframe->attrs['height']) : '').
                            (! empty($iframe->attrs['width']) ? ' width='.intval($iframe->attrs['width']) : '').
                            (! empty($query_vars['headers']) && $query_vars['headers'] !== 'false' ? ' headers="true"' : '').
                            ']';
                        break;
                        // @pest-mutate-ignore: BreakToContinue
                    case 'presentation':
                        parse_str(html_entity_decode($parsed_from_url['query_string']), $query_vars);
                        $replacement_url = 'https://docs.google.com/presentation/d/'.$parsed_from_url['embed_id'];
                        $replacements[$iframe->original] = '['.self::get_shortcode_tag().
                            ' url="'.esc_url_raw($replacement_url).'"'.
                            (! empty($iframe->attrs['height']) ? ' height='.intval($iframe->attrs['height']) : '').
                            (! empty($iframe->attrs['width']) ? ' width='.intval($iframe->attrs['width']) : '').
                            (! empty($query_vars['start']) && $query_vars['start'] !== 'false' ? ' start="true"' : '').
                            (! empty($query_vars['loop']) && $query_vars['loop'] !== 'false' ? ' loop="true"' : '').
                            (! empty($query_vars['delayms']) ? ' delayms='.intval($query_vars['delayms']) : '').
                            ']';
                        break;
                    case 'form':
                        // @pest-mutate-ignore: BreakToContinue
                    case 'forms':
                        $replacement_url = 'https://docs.google.com/forms/d/'.$parsed_from_url['embed_id'];
                        $replacements[$iframe->original] = '['.self::get_shortcode_tag().
                            ' url="'.esc_url_raw($replacement_url).'"'.
                            (! empty($iframe->attrs['height']) ? ' height='.intval($iframe->attrs['height']) : '').
                            (! empty($iframe->attrs['width']) ? ' width='.intval($iframe->attrs['width']) : '').
                            ']';
                        break;
                    case 'map':
                        // @pest-mutate-ignore: BreakToContinue
                    case 'maps':
                        parse_str(html_entity_decode($parsed_from_url['query_string']), $query_vars);
                        if (empty($query_vars['mid'])) {
                            // @pest-mutate-ignore: DecrementInteger
                            continue 2;
                        }

                        $replacement_url = add_query_arg(
                            [
                                'mid' => $query_vars['mid'],
                            ],
                            'https://www.google.com/maps/d/embed'
                        );
                        $replacements[$iframe->original] = '['.self::get_shortcode_tag().
                            ' url="'.esc_url_raw($replacement_url).'"'.
                            (! empty($iframe->attrs['height']) ? ' height='.intval($iframe->attrs['height']) : '').
                            (! empty($iframe->attrs['width']) ? ' width='.intval($iframe->attrs['width']) : '').
                            ']';
                        break;
                        // @pest-mutate-ignore: BreakToContinue
                    case 'fusiontables':
                        parse_str(html_entity_decode($parsed_from_url['query_string']), $query_vars);
                        $replacement_url = add_query_arg($query_vars, 'https://www.google.com/fusiontables/embedviz');
                        $replacements[$iframe->original] = '['.self::get_shortcode_tag().
                            ' url="'.esc_url_raw($replacement_url).'"'.
                            (! empty($iframe->attrs['height']) ? ' height='.intval($iframe->attrs['height']) : '').
                            (! empty($iframe->attrs['width']) ? ' width='.intval($iframe->attrs['width']) : '').
                            ']';
                        break;
                } // End switch().
            }

            // End foreach().
            $content = self::make_replacements_to_content($content, $replacements);
        } // End if().

        return $content;
    }

    public static function callback(
        $attrs,
        // @pest-mutate-ignore: EmptyStringToNotEmpty
        $content = ''
    ): string {

        if (empty($attrs['url'])) {
            return '';
        }

        // A URL on a host that is not Google has no document type, so the type check covers the host too.
        $type = self::get_document_type($attrs['url']);
        // @pest-mutate-ignore: RemoveEarlyReturn
        if (! $type) {
            return '';
        }

        $iframe_classes = "uams-shortcodes-googledocs-{$type}".
            (empty($attrs['disableresponsiveness']) ? ' uams-shortcodes-responsive' : '');
        $inner_content = '';
        $width_attr = ! empty($attrs['width']) ? intval($attrs['width']) : '';
        $height_attr = ! empty($attrs['height']) ? intval($attrs['height']) : '';
        $additional_attributes = [
            'frameborder' => '0',
            'marginheight' => '0',
            'marginwidth' => '0',
        ];

        switch ($type) {
            // @pest-mutate-ignore: BreakToContinue
            case 'document':
                $url = add_query_arg(
                    [
                        'embedded' => 'true',
                    ],
                    $attrs['url'].'/pub'
                );
                break;
                // @pest-mutate-ignore: BreakToContinue
            case 'spreadsheet':
                $url = add_query_arg(
                    [
                        'widget' => 'true',
                        'headers' => ! empty($attrs['headers']) ? 'true' : 'false',
                    ],
                    $attrs['url'].'/pubhtml'
                );
                break;
                // @pest-mutate-ignore: BreakToContinue
            case 'presentation':
                $url = add_query_arg(
                    [
                        'start' => ! empty($attrs['start']) ? 'true' : 'false',
                        'loop' => ! empty($attrs['loop']) ? 'true' : 'false',
                        'delayms' => ! empty($attrs['delayms']) ? intval($attrs['delayms']) : '3000',
                    ],
                    $attrs['url'].'/embed'
                );
                $additional_attributes = [
                    'allowfullscreen' => 'true',
                    'mozallowfullscreen' => 'true',
                    'webkitallowfullscreen' => 'true',
                ];
                break;
                // @pest-mutate-ignore: BreakToContinue
            case 'form':
                $url = add_query_arg(
                    [
                        'embedded' => 'true',
                    ],
                    $attrs['url'].'/viewform'
                );
                $inner_content = 'Loading...';
                break;
            case 'map':
                // @pest-mutate-ignore: BreakToContinue
            case 'fusiontable':
                $url = $attrs['url'];
                break;
            default:
                return '';
        } // End switch().

        return '<iframe class="'.esc_attr($iframe_classes).'" '.
            'src="'.esc_url($url).'" '.
            ($width_attr ? 'width="'.esc_attr($width_attr).'" ' : '').
            ($height_attr ? 'height="'.esc_attr($height_attr).'" ' : '').
            array_reduce(
                array_keys($additional_attributes),
                fn (string $attribute_string, string $attr_key): string => $attribute_string.sanitize_key($attr_key).'="'.esc_attr($additional_attributes[$attr_key]).'" ',
                ''
            ).'>'.
            ($inner_content ? esc_html($inner_content) : '').
            '</iframe>';
    }

    /**
     * Parse the URL of an iframe into get the pieces necessary to build a shortcode
     *
     * @param string URL
     * @return array Array with the following attributes: "doc_type", "embed_id", "view_name", "query_string"
     */
    private static function parse_from_url($url): ?array
    {
        if (! in_array(self::parse_url($url, PHP_URL_HOST), self::valid_hosts(), true)) {
            return null;
        }

        $url_parts_regex = '#(?P<subdomain>docs|www)\.google\.com/' // The subdomain. Not used
            .'(?P<doc_type>\w*)'                                   // First path indicates the document type
            .'(/d/(?P<embed_id>.*?))?'                             // All Google Doc URLs (except fusion tables) have an embed ID
            .'(?:/(?P<view_name>\w*))?'                            // Some URLs contain a verb, like "embed" or "pub" identifying the view
            .'(?:\?(?P<query_string>[^/?]+))?$#';                  // Some have additional options stored in a query string

        if (preg_match($url_parts_regex, $url, $matches)) {
            // A trailing group that did not match is left out of $matches, so a URL with no query string has no key.
            return $matches + ['query_string' => ''];
        }

        return null;
    }

    /**
     * Get the document type from an embed iframe URL
     *
     * Differs from the regex in self::parse_from_url in that the embed urls we
     * store here don't always contain the view_name path part.
     *
     * @param string URL
     * @return string|false One of the supported document types if matched, false if otherwise
     */
    private static function get_document_type($url): false|string
    {
        $parsed_url = self::parse_from_url($url);

        if (! $parsed_url) {
            return false;
        }

        // Sometimes the document type path part is plural, sometimes singular. Remove the trailing "s" to normalize this.
        return rtrim($parsed_url['doc_type'], 's');
    }
}

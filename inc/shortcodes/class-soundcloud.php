<?php

declare(strict_types=1);

namespace UAMS_Shortcakes\Shortcodes;

class SoundCloud extends Shortcode
{
    public static function get_shortcode_ui_args(): array
    {
        return [
            'label' => esc_html__('SoundCloud', 'uams_shortcodes'),
            'listItemImage' => '<img src="'.esc_url(UAMS_SHORTCAKES_URL_ROOT.'assets/images/svg/icon-soundcloud.svg').'" />',
            'attrs' => [
                [
                    'label' => esc_html__('URL', 'uams_shortcodes'),
                    'attr' => 'url',
                    'type' => 'text',
                    'description' => esc_html__('Full URL to the SoundCloud track.', 'uams_shortcodes'),
                ],
                [
                    'label' => esc_html__('Type', 'uams_shortcodes'),
                    'attr' => 'type',
                    'type' => 'select',
                    'options' => [
                        'simple' => esc_html__('Simple', 'uams_shortcodes'),
                        'visual' => esc_html__('Visual', 'uams_shortcodes'),
                    ],
                ],
                [
                    'label' => esc_html__('Autoplay', 'uams_shortcodes'),
                    'attr' => 'autoplay',
                    'type' => 'select',
                    'options' => [
                        '0' => esc_html__('No', 'uams_shortcodes'),
                        '1' => esc_html__('Yes', 'uams_shortcodes'),
                    ],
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
                if (self::parse_url($iframe->attrs['src'], PHP_URL_HOST) !== 'w.soundcloud.com') {
                    continue;
                }

                // Track ID is exposed in the `url` parameter
                $query = self::parse_url($iframe->attrs['src'], PHP_URL_QUERY);
                $query = str_replace('&amp;', '&', $query);
                parse_str($query, $args);
                if (empty($args['url'])) {
                    continue;
                }

                $type = ! empty($args['visual']) && $args['visual'] === 'true' ? 'visual' : 'simple';
                $autoplay = ! empty($args['auto_play']) && $args['auto_play'] === 'true' ? '1' : '0';
                $replacements[$iframe->original] = '['.self::get_shortcode_tag().' url="'.esc_url_raw($args['url']).'" type="'.$type.'" autoplay="'.$autoplay.'"]';
            }

            $content = self::make_replacements_to_content($content, $replacements);
        }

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

        $host = self::parse_url($attrs['url'], PHP_URL_HOST);
        if (! in_array($host, ['soundcloud.com', 'api.soundcloud.com'], true)) {
            return '';
        }

        // Use the track URL in the API request. It will be redirected to the proper track ID
        $embed_url = 'https://w.soundcloud.com/player/?url='.rawurlencode($attrs['url']);
        $height = 166;
        if (! empty($attrs['type']) && $attrs['type'] === 'visual') {
            $embed_url = add_query_arg('visual', 'true', $embed_url);
            $height = 450;
        }

        if (! empty($attrs['autoplay'])) {
            $embed_url = add_query_arg('auto_play', 'true', $embed_url);
        }

        return sprintf('<iframe width="%s" height="%d" scrolling="no" frameborder="no" src="%s"></iframe>', esc_attr('100%'), esc_attr($height), esc_url($embed_url));
    }
}

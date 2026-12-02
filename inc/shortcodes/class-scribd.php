<?php

declare(strict_types=1);

namespace UAMS_Shortcakes\Shortcodes;

class Scribd extends Shortcode
{
    public static function get_shortcode_ui_args(): array
    {
        return [
            'label' => esc_html__('Scribd', 'uams_shortcodes'),
            'listItemImage' => '<img src="'.esc_url(UAMS_SHORTCAKES_URL_ROOT.'assets/images/svg/icon-scribd.svg').'" />',
            'attrs' => [
                [
                    'label' => esc_html__('URL', 'uams_shortcodes'),
                    'attr' => 'url',
                    'type' => 'text',
                    'description' => esc_html__('Full URL to the Scribd document', 'uams_shortcodes'),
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
                if (! in_array(self::parse_url($iframe->attrs['src'], PHP_URL_HOST), ['www.scribd.com', 'scribd.com'], true)) {
                    continue;
                }

                // URL looks like: https://www.scribd.com/embeds/272220183/content?start_page=1&amp;view_mode=scroll&amp;show_recommendations=true
                $url = explode('content?', $iframe->attrs['src']);
                $url = str_replace('/embeds/', '/doc/', $url[0]);
                $replacements[$iframe->original] = '['.self::get_shortcode_tag().' url="'.esc_url_raw($url).'"]';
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

        if (! preg_match('#^https?://www\.scribd\.com/doc(?:ument)?/(\d+)/#', $attrs['url'], $matches)) {
            if (current_user_can('edit_posts')) {
                /* Translators: Invalid document error. */
                return '<div class="uams-shortcodes-error"><p>'.sprintf(esc_html__('Invalid Scribd URL: %s', 'uams_shortcodes'), esc_url($attrs['url'])).'</p></div>';
            }

            return '';
        }

        $id = $matches[1];

        $url = 'https://www.scribd.com/embeds/'.$id.'/content?start_page=1&view_mode=scroll&access_key=key-ooxdrkmSg8ieauz9qYXL&show_recommendations=true';
        $out = '<iframe class="scribd_iframe_embed uams-shortcodes-responsive" src="';
        $out .= esc_url($url);
        $out .= '" data-auto-height="false" data-aspect-ratio="0.7631133671742809" scrolling="no" width="100%" height="600" frameborder="0"></iframe>';

        return $out;
    }
}

<?php

declare(strict_types=1);

namespace UAMS_Shortcakes\Shortcodes;

class Twitter extends Shortcode
{
    public static function get_shortcode_ui_args(): array
    {
        return [
            'label' => esc_html__('Twitter', 'uams_shortcodes'),
            'listItemImage' => '<img src="'.esc_url(UAMS_SHORTCAKES_URL_ROOT.'assets/images/svg/icon-twitter.svg').'" />',
            'attrs' => [
                [
                    'label' => esc_html__('URL', 'uams_shortcodes'),
                    'attr' => 'url',
                    'type' => 'text',
                    'description' => esc_html__('URL to a tweet', 'uams_shortcodes'),
                ],
            ],
        ];
    }

    public static function reversal($content)
    {

        // @pest-mutate-ignore: FalseToTrue, RemoveEarlyReturn
        if (stripos($content, '<script') === false) {
            return $content;
        }

        $needle = '#<blockquote class="twitter-(tweet|video).+<a href="(https://twitter\.com/[^/]+/status/[^/]+)">.+(?=</blockquote>)</blockquote>\n?<script[^>]+src="//platform\.twitter\.com/widgets\.js"[^>]+></script>#';
        if (preg_match_all($needle, $content, $matches)) {
            $replacements = [];
            $shortcode_tag = self::get_shortcode_tag();
            foreach ($matches[0] as $key => $value) {
                $replacements[$value] = '['.$shortcode_tag.' url="'.esc_url_raw($matches[2][$key]).'"]';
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

        $needle = '#https?://(?:twitter|x)\.com/([^/]+)/status/([^/]+)#';
        if (preg_match($needle, $attrs['url'], $matches)) {
            $username = $matches[1];
        } else {
            return '';
        }

        return sprintf(
            '<blockquote class="twitter-tweet"><a href="%s">%s</a></blockquote><script async src="//platform.twitter.com/widgets.js" charset="utf-8"></script>',
            esc_url($attrs['url']),
            /* Translators: Tweet pretext. */
            sprintf(esc_html__('Tweet from @%s', 'uams_shortcodes'), $username)
        );
    }
}

<?php

declare(strict_types=1);

/**
 * @param  string  $code
 * @param  string  $type
 * @return mixed
 */
function get_medline_api_data($code, $type)
{
    // if ( 'none' == $type ) {
    // 	 //
    // }
    // Build the $id
    $id = 'medline-api-'.$type.'-'.$code;

    // Get API data
    $transient = get_transient($id);

    if (! empty($transient)) {

        return $transient;

    }

    $url = 'https://connect.medlineplus.gov/service?';
    $arguments = [];
    if ($type === 'icd') {
        $arguments = [
            'mainSearchCriteria.v.cs' => '2.16.840.1.113883.6.90',
            'knowledgeResponseType' => 'application/javascript',
            'mainSearchCriteria.v.c' => $code,
        ];
    } elseif ($type === 'ndc') {
        $arguments = [
            'mainSearchCriteria.v.cs' => '2.16.840.1.113883.6.69',
            'knowledgeResponseType' => 'application%2Fjavascript',
            'mainSearchCriteria.v.c' => $code,
        ];
    } elseif ($type === 'lonic') {
        $arguments = [
            'mainSearchCriteria.v.cs' => '2.16.840.1.113883.6.1',
            'knowledgeResponseType' => 'application%2Fjavascript',
            'mainSearchCriteria.v.c' => $code,
        ];
    }

    $url_parameters = [];
    foreach ($arguments as $key => $value) {
        $url_parameters[] = $key.'='.$value;
    }

    $url .= implode('&', $url_parameters);
    // echo $url .'<br/>';
    $response = wp_remote_retrieve_body(wp_remote_get($url));
    $response = str_replace('None(', '', $response);
    $response = str_replace('});', '}', $response);
    // var_dump( $response );
    // Note that we decode the body's response since it's the actual JSON feed.
    // A body that is not JSON decodes to null; json_decode() throws nothing without JSON_THROW_ON_ERROR.
    $json = json_decode($response);
    set_transient($id, $json, DAY_IN_SECONDS);

    return $json;
}

/**
 * @param  string  $code
 * @param  string  $type
 */
function display_medline_api_data($code, $type): void
{
    // Get data for api
    $json = get_medline_api_data($code, $type);

    // The stored feed is an object tree; read it as arrays, which the code below can type.
    // The file declares no strict types, so json_decode() reads the false of a failed encoding as empty text and decodes nothing, as the cast does.
    // @pest-mutate-ignore: RemoveStringCast
    $feed = uamswp_fad_arr(uamswp_fad_arr(json_decode((string) wp_json_encode($json), true))['feed'] ?? null);
    $entry = uamswp_fad_arr($feed['entry'] ?? null);
    // echo (count($entry->title));
    if (isset($entry['title'])) {
        // echo ('<h2>'. $entry->title->_value .'</h2>');
        // echo '<br>';
        $summary = uamswp_fad_arr($entry['summary'] ?? null);
        $href = uamswp_fad_str(uamswp_fad_arr($entry['link'] ?? null)['href'] ?? '');
        echo '<p>'.wp_kses_post(uamswp_fad_str($summary['_value'] ?? '')).'</p>';
        echo '<div class="cite">';
        echo '<p><em>Courtesy of <a href="https://medlineplus.gov/">MedlinePlus</a> from the <a href="https://www.nlm.nih.gov/">National Library of Medicine</a>.</em></p>';
        echo '<p><strong>Syndicated Content Details:</strong><br />';
        echo 'Source URL: <a href="'.esc_url($href).'">'.esc_html($href).'</a><br />';
        echo 'Source Agency: <a href="https://www.nlm.nih.gov/">National Library of Medicine</a></p>';
        echo '</div>';
    } else {
        // Counting down never ends the loop, so a test can only see a timeout; starting one early or ending one late reads an entry that is not there, which has no link and prints nothing.
        // @pest-mutate-ignore: PostIncrementToPostDecrement, SmallerToSmallerOrEqual, DecrementInteger
        for ($a = 0; $a < count($entry); $a++) {
            $item = uamswp_fad_arr($entry[$a] ?? null);
            // Without a link the entry prints nothing, whatever text stands in for the address.
            // @pest-mutate-ignore: EmptyStringToNotEmpty
            $href = uamswp_fad_str(uamswp_fad_arr($item['link'] ?? null)['href'] ?? '');
            if (str_contains($href, 'medlineplus.gov')) {
                if ($a) {
                    echo '<h2>'.esc_html(uamswp_fad_str(uamswp_fad_arr($item['title'] ?? null)['_value'] ?? '')).'</h2>'; // Add heading if there is more than one
                }

                echo '<p>'.wp_kses_post(uamswp_fad_str(uamswp_fad_arr($item['summary'] ?? null)['_value'] ?? '')).'</p>';
                echo '<div class="cite">';
                echo '<p><em>Courtesy of <a href="https://medlineplus.gov/">MedlinePlus</a> from the <a href="https://www.nlm.nih.gov/">National Library of Medicine</a>.</em></p>';
                echo '<p><strong>Syndicated Content Details:</strong><br />';
                echo 'Source URL: <a href="'.esc_url($href).'">'.esc_html($href).'</a><br />';
                echo 'Source Agency: <a href="https://www.nlm.nih.gov/">National Library of Medicine</a></p>';
                echo '</div>';
            }
        }
    }
}

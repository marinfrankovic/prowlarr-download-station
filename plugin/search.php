<?php
/**
 * Prowl Station - Synology Download Station search plugin
 *
 * Searches your self-hosted Prowlarr instance and returns aggregated results
 * from every indexer you have enabled there. Prowlarr (with FlareSolverr, if you
 * run it) handles all scraping and Cloudflare bypass on the server side, so
 * Download Station only ever talks to Prowlarr's local JSON API.
 *
 * Configuration comes from the Download Station account dialog for this engine:
 *   Username = Prowlarr base URL   e.g. http://192.168.1.10:9696
 *   Password = Prowlarr API key    (Prowlarr -> Settings -> General -> API Key)
 *
 * Optional: restrict the search to specific indexer IDs by appending them to the
 * Username after a pipe, for example:
 *   http://192.168.1.10:9696 | 4,5,19
 * Leave the pipe off to search every enabled indexer.
 *
 * Download Station calls, in order:
 *   VerifyAccount($username, $password)          -> Test Connection button
 *   prepare($curl, $query, $username, $password) -> configure the HTTP request
 *   parse($plugin, $response)                    -> emit results via addResult()
 */
class SynoDLMSearchProwlStation
{
    /** Max results to request from Prowlarr per search. */
    private $limit = 100;

    public function __construct()
    {
    }

    /**
     * Powers the "Test Connection" button. Confirms the URL and API key reach
     * Prowlarr and return a valid indexer list.
     */
    public function VerifyAccount($username, $password)
    {
        $cfg = $this->parseAccount($username);
        if ($cfg['base'] === '' || $password === '') {
            return false;
        }

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $cfg['base'] . '/api/v1/indexer?apikey=' . rawurlencode($password));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        $body = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code !== 200 || $body === false) {
            return false;
        }
        $data = json_decode($body, true);
        return is_array($data);
    }

    /**
     * Configure the curl handle Download Station will execute.
     */
    public function prepare($curl, $query, $username, $password)
    {
        $cfg = $this->parseAccount($username);

        $url = $cfg['base'] . '/api/v1/search?type=search&limit=' . $this->limit
             . '&query=' . rawurlencode($query);
        foreach ($cfg['ids'] as $id) {
            $url .= '&indexerIds=' . rawurlencode($id);
        }
        $url .= '&apikey=' . rawurlencode($password);

        curl_setopt($curl, CURLOPT_URL, $url);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($curl, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($curl, CURLOPT_TIMEOUT, 90);
        curl_setopt($curl, CURLOPT_HTTPHEADER, array('Accept: application/json'));
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
    }

    /**
     * Parse Prowlarr's JSON response and feed each result to Download Station.
     */
    public function parse($plugin, $response)
    {
        $data = json_decode($response, true);
        if (!is_array($data)) {
            return 0;
        }

        $count = 0;
        foreach ($data as $r) {
            if (!is_array($r)) {
                continue;
            }

            $title = isset($r['title']) ? trim($r['title']) : '';

            // Prefer a magnet link, fall back to Prowlarr's download proxy URL.
            $dl = '';
            if (!empty($r['magnetUrl'])) {
                $dl = $r['magnetUrl'];
            } elseif (!empty($r['downloadUrl'])) {
                $dl = $r['downloadUrl'];
            } elseif (!empty($r['guid']) && stripos($r['guid'], 'magnet:') === 0) {
                $dl = $r['guid'];
            }

            if ($title === '' || $dl === '') {
                continue;
            }

            $size  = isset($r['size']) ? (int) $r['size'] : 0;
            $date  = !empty($r['publishDate']) ? date('Y-m-d', strtotime($r['publishDate'])) : date('Y-m-d');
            $page  = !empty($r['infoUrl']) ? $r['infoUrl'] : (!empty($r['guid']) ? $r['guid'] : '');
            $hash  = !empty($r['infoHash']) ? $r['infoHash'] : md5($dl);
            $seeds = isset($r['seeders']) ? (int) $r['seeders'] : 0;
            $leechs = isset($r['leechers']) ? (int) $r['leechers']
                    : (isset($r['peers']) ? (int) $r['peers'] : 0);

            $category = '';
            if (!empty($r['categories']) && is_array($r['categories'])) {
                foreach ($r['categories'] as $c) {
                    if (!empty($c['name'])) {
                        $category = $c['name'];
                        break;
                    }
                }
            }
            $indexer = isset($r['indexer']) ? $r['indexer'] : '';
            if ($indexer !== '') {
                $category = $category !== '' ? ($category . ' / ' . $indexer) : $indexer;
            }

            $plugin->addResult($title, $dl, $size, $date, $page, $hash, $seeds, $leechs, $category);
            $count++;
        }

        return $count;
    }

    /**
     * Split the Username field into a base URL and an optional indexer-ID list.
     * Accepts "http://host:9696" or "http://host:9696 | 4,5,19".
     */
    private function parseAccount($username)
    {
        $parts = preg_split('/\s*\|\s*/', trim((string) $username), 2);
        $base  = rtrim($parts[0], '/');
        $ids   = array();
        if (isset($parts[1]) && trim($parts[1]) !== '') {
            foreach (preg_split('/\s*,\s*/', trim($parts[1])) as $id) {
                if ($id !== '') {
                    $ids[] = $id;
                }
            }
        }
        return array('base' => $base, 'ids' => $ids);
    }
}

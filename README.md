# Prowl Station

A Synology **Download Station** search plugin that queries your self-hosted
**[Prowlarr](https://prowlarr.com/)** instance and returns results from every
indexer you have enabled there.

Prowlarr (with [FlareSolverr](https://github.com/FlareSolverr/FlareSolverr) if you
run it) does the scraping and Cloudflare bypass on the server side, so Download
Station only ever talks to Prowlarr's local JSON API. That is why this works where
per-site Download Station plugins fail: the NAS PHP runtime has no JavaScript or
Cloudflare engine, and it never needs one.

Jackett already has an official Download Station plugin. Prowlarr does not. This
fills that gap.

## How it works

```
Download Station  ->  Prowl Station (.dlm)  ->  Prowlarr /api/v1/search  ->  your indexers
```

The plugin reads your Prowlarr URL and API key from Download Station's account
dialog, calls `GET /api/v1/search`, parses the JSON, and hands each result to
Download Station. Downloads go through Prowlarr's own download proxy (or a magnet
link when the indexer provides one).

## Requirements

- A running **Prowlarr** instance reachable from your Synology over the LAN.
- Synology **Download Station** with **BT Search** enabled.
- At least one indexer configured in Prowlarr.

## Install

1. Download `prowl-station.dlm` from this repository (or build it, see below).
2. In Download Station, open **Settings -> BT Search -> Search Engines**.
3. Click **Add**, choose `prowl-station.dlm`, and confirm.
4. Select **Prowl Station** in the list, then set its account (next section).

## Configure

Prowl Station reads its settings from the Download Station account dialog for the
engine. Select **Prowl Station**, open its account settings, and enter:

| Field | Value |
|-------|-------|
| **Username** | Your Prowlarr base URL, e.g. `http://192.168.1.10:9696` |
| **Password** | Your Prowlarr API key |

Find the API key in **Prowlarr -> Settings -> General -> API Key**.

Click **Test Connection**. A pass means the URL and key reached Prowlarr and it
returned a valid indexer list.

### Optional: limit to specific indexers

By default Prowl Station searches every enabled indexer. To restrict it, append a
pipe and a comma-separated list of Prowlarr indexer IDs to the **Username**:

```
http://192.168.1.10:9696 | 4,5,19
```

Find each indexer's ID in Prowlarr, or list them:

```
curl "http://192.168.1.10:9696/api/v1/indexer?apikey=YOUR_KEY"
```

## Use

Open **BT Search** in Download Station, type a query, and pick **Prowl Station**.
Results stream in from your Prowlarr indexers. Select one to download.

## Build from source

The package is a gzipped tar of two files (`INFO` and `search.php`) at the archive
root.

**Linux / macOS / Synology:**

```bash
./build.sh
```

**Windows:**

```powershell
powershell -ExecutionPolicy Bypass -File .\build.ps1
```

Both produce `prowl-station.dlm` in the repository root.

## Security notes

- Your Prowlarr **API key is stored on the NAS** in Download Station's plugin
  account store. Anyone with admin access to the Synology can read it. This is a
  LAN tool; keep Prowlarr bound to your local network.
- The plugin talks to Prowlarr over whatever scheme you enter. For plain HTTP on
  the LAN this is fine. It skips TLS verification so self-signed HTTPS also works.
- No credentials leave your network. The only outbound calls go to your own
  Prowlarr instance.

## Troubleshooting

- **Test Connection fails.** Check the URL includes the scheme and port
  (`http://host:9696`), the API key is correct, and the NAS can reach Prowlarr
  (`curl http://host:9696/api/v1/indexer?apikey=KEY` from the NAS shell).
- **Engine shows "Disconnected".** Download Station pings the plugin's `site` URL,
  not Prowlarr. Ignore it; the real check is Test Connection and a live search.
- **No results for a term that works in Prowlarr.** Confirm the indexers that
  carry those results are enabled in Prowlarr, and that any Cloudflare-protected
  ones are routed through FlareSolverr in Prowlarr.
- **Some indexers return nothing.** Cloudflare-protected sites need a FlareSolverr
  proxy configured and tagged in Prowlarr. That is a Prowlarr setting, not a
  Prowl Station one.

## How the plugin interface works

Download Station calls three methods on the plugin class:

- `VerifyAccount($username, $password)` backs the Test Connection button.
- `prepare($curl, $query, $username, $password)` sets the request URL on the curl
  handle Download Station hands it.
- `parse($plugin, $response)` decodes the response and calls
  `$plugin->addResult($title, $downloadUrl, $size, $date, $page, $hash, $seeds, $leechs, $category)`
  for each hit.

## License

MIT. See [LICENSE](LICENSE).

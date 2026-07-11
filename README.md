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

## What you need before you start

- A Synology NAS with **Download Station** installed.
- A running **Prowlarr** with at least one indexer added, reachable from your NAS
  (for example `http://192.168.1.10:9696`).
- Two things written down (steps below show where to get them):
  1. Your **Prowlarr address** (the URL you open Prowlarr with).
  2. Your **Prowlarr API key**.

## Setup guide (step by step)

### Step 1 - Get your Prowlarr address

Open Prowlarr in your browser. Copy the address bar up to the port number, with no
extra path. It looks like this:

```
http://192.168.1.10:9696
```

Use `http` (not `https`) unless you set up HTTPS yourself. Do not add a `/` at the
end.

### Step 2 - Get your Prowlarr API key

1. In Prowlarr, click **Settings** in the left menu.
2. Click **General**.
3. Find the **API Key** box and copy the long code (about 32 characters).

Keep it handy. You will paste it in Step 5.

### Step 3 - Download the plugin file

Go to the [**Releases**](https://github.com/marinfrankovic/prowlarr-download-station/releases)
page of this project and download **`prowl-station.dlm`**.

Do not open or edit this file. It is a packaged plugin, and it looks like gibberish
in a text editor. That is normal. Just save it somewhere you can find it, like your
Downloads folder.

### Step 4 - Add the plugin to Download Station

1. Open **Download Station** on your Synology (through DSM in your browser).
2. Click the **gear icon** (Settings) at the top.
3. Go to **BT Search**.
4. Under **Search Engines**, click **Add**.
5. Browse to the `prowl-station.dlm` file you downloaded and confirm.

**Prowl Station** now appears in the search engine list. Make sure its checkbox is
ticked (enabled).

### Step 5 - Enter your Prowlarr address and key

1. In the same **Search Engines** list, click **Prowl Station** to select it.
2. Click **Edit** (or the account/login option that appears for it).
3. A small window asks for a **Username** and **Password**. Enter:

| Field | What to type |
|-------|--------------|
| **Username** | Your Prowlarr address from Step 1, e.g. `http://192.168.1.10:9696` |
| **Password** | Your Prowlarr API key from Step 2 |

4. Click **Test Connection** (or **OK** then test). A success message means it
   works. If it fails, re-check the address and the key.

> The Username field is used for the address and the Password field for the key.
> That is on purpose - Download Station only gives a plugin these two boxes, so
> Prowl Station reuses them.

### Step 6 - Search and download

1. In Download Station, click **BT Search** on the left.
2. Type what you are looking for and press Enter.
3. Pick **Prowl Station** as the search engine if asked.
4. Results come from your own Prowlarr indexers. Click one, then **Download**.

That is the whole setup. You only do Steps 1-5 once.

## Optional: search only certain indexers

By default Prowl Station searches every indexer you have enabled in Prowlarr. To
limit it to specific ones, add a space, a `|`, and the indexer ID numbers to the
**Username** in Step 5:

```
http://192.168.1.10:9696 | 4,5,19
```

To find the ID numbers, run this from any computer on your network (replace the
address and `YOUR_KEY`):

```
curl "http://192.168.1.10:9696/api/v1/indexer?apikey=YOUR_KEY"
```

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

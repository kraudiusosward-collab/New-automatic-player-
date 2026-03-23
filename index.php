<?php
// --- SEHEMU YA ADMIN: WEKA RUHUSA HAPA ---
$authorized_apps = [
    "com.kraudius.kraudiustv" => [
        "token" => "0094559f-4b0a-4268-a476-7a6c10c73e77",
        "expiry" => "2026-12-31" // Tarehe ya mwisho: Mwaka-Mwezi-Siku
    ],
    "com.test.app" => [
        "token" => "abc-123",
        "expiry" => "2024-05-01"
    ]
];

// 1. Pata data kutoka kwenye URL (pkg, token, channel)
$user_pkg = $_GET['pkg'] ?? '';
$user_token = $_GET['token'] ?? '';
$channel_id = $_GET['id'] ?? 'azam-two'; // ID ya channel mfano: azam-two

// 2. KUKAGUA RUHUSA (Security Check)
if (!isset($authorized_apps[$user_pkg])) {
    die("Kosa: App hii haina ruhusa ya kutumia streaming hii.");
}

$app_data = $authorized_apps[$user_pkg];
if ($app_data['token'] !== $user_token) {
    die("Kosa: Token batili.");
}

$today = date("Y-m-d");
if ($today > $app_data['expiry']) {
    die("Kosa: Muda wa matumizi ya app hii umeisha. Wasiliana na Admin.");
}

// 3. CHUKUA DATA AUTOMATIC KUTOKA KWENYE CHANZO (Scraping)
// Kumbuka: Hapa tunatumia file_get_contents au CURL kupata data za sasa
$source_url = "https://dde.ct.ws/azam.php";
$source_data = file_get_contents($source_url);

// HAPA: Unahitaji logic ya kupata URL na Key kulingana na muundo wa azam.php
// Kwa mfano huu, tunajifanya tumeshapata data (Variables hizi zijazwe na scraping logic)
$mpdUrl = "https://example.com/live/azam2.mpd"; // Hii itatoka kwenye source
$clearKey = "1234567890abcdef1234567890abcdef:abcdef1234567890abcdef1234567890"; // Hii itatoka kwenye source
?>

<!doctype html>
<html lang="sw">
<head>
    <meta charset="UTF-8">
    <title>Kraudius TV - Playing <?php echo htmlspecialchars($channel_id); ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/shaka-player/4.9.2/shaka-player.ui.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/shaka-player/4.9.2/controls.css">
    <style>
        html, body { margin: 0; padding: 0; background: #000; width: 100%; height: 100%; overflow: hidden; }
        #videoContainer { width: 100%; height: 100%; }
        video { width: 100%; height: 100%; }
    </style>
</head>
<body>
    <div id="videoContainer" data-shaka-player-container>
        <video id="video" autoplay playsinline data-shaka-player></video>
    </div>

    <script>
        async function initPlayer() {
            const video = document.getElementById('video');
            const videoContainer = document.getElementById('videoContainer');
            const player = new shaka.Player(video);
            const ui = new shaka.ui.Overlay(player, videoContainer, video);

            ui.configure({
                'controlPanelElements': ['play_pause', 'time_and_duration', 'spacer', 'mute', 'volume', 'quality', 'fullscreen']
            });

            // Data zilizochukuliwa automatic na PHP
            const mpdUrl = "<?php echo $mpdUrl; ?>";
            const clearKeyStr = "<?php echo $clearKey; ?>";

            if (clearKeyStr) {
                const [kid, key] = clearKeyStr.split(":");
                player.configure({
                    drm: {
                        clearKeys: { [kid]: key }
                    }
                });
            }

            try {
                await player.load(mpdUrl);
            } catch (e) {
                console.error("Error loading video", e);
            }
        }

        document.addEventListener('shaka-ui-loaded', initPlayer);
    </script>
</body>
</html>
/**
 * Auto refresh gambar/stream kamera pada halaman Monitoring Langsung
 * Interval diambil dari pengaturan sistem (window.autoRefreshInterval, dalam detik)
 */
document.addEventListener('DOMContentLoaded', function () {
    const interval = (window.autoRefreshInterval || 10) * 1000;

    document.querySelectorAll('.cam-stream-video').forEach(function (video) {
        const streamUrl = video.getAttribute('data-src');
        if (window.Hls && window.Hls.isSupported()) {
            const hls = new window.Hls({ enableWorker: true, lowLatencyMode: true });
            hls.loadSource(streamUrl);
            hls.attachMedia(video);
        } else if (video.canPlayType('application/vnd.apple.mpegurl')) {
            video.src = streamUrl;
        }
    });

    function refreshStreams() {
        document.querySelectorAll('.cam-stream-img').forEach(function (img) {
            const baseSrc = img.getAttribute('data-src');
            img.src = baseSrc + (baseSrc.includes('?') ? '&' : '?') + 't=' + Date.now();
        });
        const lastUpdated = document.getElementById('lastUpdatedTime');
        if (lastUpdated) {
            lastUpdated.textContent = new Date().toLocaleTimeString();
        }
    }

    if (document.querySelector('.cam-stream-img')) {
        setInterval(refreshStreams, interval);
    }
});

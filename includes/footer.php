</main>

<footer class="footer-soft mt-5 py-4">
    <div class="container d-flex justify-content-between flex-wrap gap-2">
        <span>Smart Study Spot</span>
        <span>Temukan tempat belajar terbaikmu.</span>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const badge = document.getElementById('communityNotificationBadge');

    if (!badge) return;

    async function updateNotifications() {
        try {
            const response = await fetch(
                'community_notifications.php',
                { cache: 'no-store' }
            );

            if (!response.ok) return;

            const data = await response.json();
            const count = Number(data.count || 0);

            badge.textContent = count > 99 ? '99+' : count;
            badge.style.display = count > 0 ? 'inline-block' : 'none';

        } catch (error) {
            console.error('Gagal memperbarui notifikasi:', error);
        }
    }

    updateNotifications();
    setInterval(updateNotifications, 5000);
});
</script>

</body>
</html>
@auth
    {{-- បង្កើនលេខ badge សារភ្លាមៗ ពេលមានសារថ្មី (លើកលែងតែកំពុងបើកការសន្ទនានោះ) --}}
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (!window.Echo) return;
            window.Echo.private('App.Models.User.{{ auth()->id() }}').listen('.message.sent', (e) => {
                if (location.pathname === '/chat/' + e.message.conversation_id) return;
                const badge = document.getElementById('nav-message-badge');
                if (!badge) return;
                const count = (parseInt(badge.dataset.count || '0', 10) || 0) + 1;
                badge.dataset.count = count;
                badge.textContent = count;
                badge.classList.remove('hidden');
            });
        });
    </script>
@endauth

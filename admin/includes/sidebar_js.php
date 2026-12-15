<script>
const sidebar = document.getElementById('sidebar');
const mainContent = document.getElementById('mainContent');
const sidebarToggle = document.getElementById('sidebarToggle');
let isSidebarOpen = true;
sidebarToggle.addEventListener('click', () => {
    if (isSidebarOpen) {
        sidebar.classList.remove('w-64'); sidebar.classList.add('w-20');
        mainContent.classList.remove('ml-64'); mainContent.classList.add('ml-20');
        document.querySelectorAll('#sidebar span, #sidebar p, #sidebar h4').forEach(el => el.classList.add('hidden'));
        document.querySelectorAll('#sidebar nav a').forEach(el => { el.classList.add('justify-center'); el.classList.remove('px-6'); el.classList.add('px-0'); });
        document.querySelectorAll('#sidebar nav i').forEach(el => { el.classList.remove('mr-3'); el.classList.add('mx-auto'); });
    } else {
        sidebar.classList.add('w-64'); sidebar.classList.remove('w-20');
        mainContent.classList.add('ml-64'); mainContent.classList.remove('ml-20');
        document.querySelectorAll('#sidebar span, #sidebar p, #sidebar h4').forEach(el => el.classList.remove('hidden'));
        document.querySelectorAll('#sidebar nav a').forEach(el => { el.classList.remove('justify-center'); el.classList.add('px-6'); el.classList.remove('px-0'); });
        document.querySelectorAll('#sidebar nav i').forEach(el => { el.classList.add('mr-3'); el.classList.remove('mx-auto'); });
    }
    isSidebarOpen = !isSidebarOpen;
    localStorage.setItem('sidebarOpen', isSidebarOpen);
});
window.addEventListener('load', () => { if (localStorage.getItem('sidebarOpen') === 'false') sidebarToggle.click(); });
</script>

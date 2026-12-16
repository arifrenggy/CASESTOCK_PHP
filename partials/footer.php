</main>
</div>
<script>
// Notifikasi pop-up: tampil 2 detik lalu hilang sendiri.
document.querySelectorAll('.toast').forEach(function (toast) {
  requestAnimationFrame(function () { toast.classList.add('show'); });
  setTimeout(function () {
    toast.classList.add('hide');
    setTimeout(function () { toast.remove(); }, 250);
  }, 2000);
});
</script>
</body>
</html>

    </main>
  </div>
</div>
<script>
document.addEventListener('keydown', function (e) { if (e.key === 'Escape') document.getElementById('cs').classList.remove('open'); });
document.addEventListener('click', function (e) { var cs = document.getElementById('cs'); if (cs.classList.contains('open') && !e.target.closest('.cs-side') && !e.target.closest('.cs-top')) cs.classList.remove('open'); });
</script>

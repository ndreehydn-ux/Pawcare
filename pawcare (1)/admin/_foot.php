</div><!-- /admin-main -->
</div><!-- /admin-layout -->
<div class="toast-container" id="toastContainer"></div>
<script>
function showToast(msg,type){
  var t=document.createElement('div');
  t.className='toast toast-'+(type||'success');
  t.textContent=msg;
  document.getElementById('toastContainer').appendChild(t);
  setTimeout(()=>t.classList.add('show'),30);
  setTimeout(()=>{t.classList.remove('show');setTimeout(()=>t.remove(),300)},3000);
}
</script>
</body>
</html>
{{-- Runs before CSS paints so the page never flashes the wrong theme. Keep in sync with resources/js/theme.js. --}}
<script>(()=>{let t=null;try{t=localStorage.getItem("novytas-theme")}catch(e){}document.documentElement.dataset.theme=t==="dark"||t==="light"?t:(matchMedia("(prefers-color-scheme: dark)").matches?"dark":"light")})()</script>

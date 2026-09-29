<footer class="site-footer">
    <div class="container footer-grid">
                <div class="footer-intro"><x-brand-logo variant="white" /><p>Эрүүл мэндийн төлөө.<br>Найдвартай сонголт бүрийн хамт.</p><span class="footer-caption">MEDICAL EQUIPMENT & HEALTHCARE</span></div>
        <div><h2>Танилцах</h2><a href="{{ route('products.index') }}">Бүтээгдэхүүн</a><a href="{{ route('about') }}">Бидний тухай</a><a href="{{ route('news') }}">Мэдээ, мэдээлэл</a></div>
        <div><h2>Танд тусалъя</h2><a href="{{ route('contact') }}">Холбоо барих</a><a href="{{ route('cart.index') }}">Миний сагс</a><a href="{{ route('contact') }}#cooperation">Байгууллагын захиалга</a></div>
        <div><h2>Хамтдаа илүүг бүтээе</h2><p>Бүтээгдэхүүн, нийлүүлэлтийн талаар бидэнтэй холбогдоорой.</p><a class="footer-contact" href="{{ route('contact') }}">Холбоо барих <x-icon name="arrow" /></a></div>
    </div>
    <div class="container footer-bottom"><span>© {{ date('Y') }} NOVYTAS. Бүх эрх хуулиар хамгаалагдсан.</span><span>Эрүүл мэнд • Итгэл • Хамтын ажиллагаа</span></div>
    @if(app()->environment('local'))
        <div class="demo-note">Local preview · Жишээ каталогийн нэр, үнэ, зураг нь бодит борлуулалтын санал биш.</div>
    @endif
</footer>

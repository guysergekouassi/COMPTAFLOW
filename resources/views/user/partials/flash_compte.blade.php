@if(session('success'))
    <div class="cpt-flash ok" role="status"><i class="fa-solid fa-circle-check mt-1"></i><div>{{ session('success') }}</div></div>
@endif
@if(session('error'))
    <div class="cpt-flash ko" role="alert"><i class="fa-solid fa-circle-exclamation mt-1"></i><div>{{ session('error') }}</div></div>
@endif
@if($errors->any())
    <div class="cpt-flash ko" role="alert">
        <i class="fa-solid fa-circle-exclamation mt-1"></i>
        <div>Certaines informations sont à corriger :
            <ul>@foreach($errors->all() as $erreur)<li>{{ $erreur }}</li>@endforeach</ul>
        </div>
    </div>
@endif

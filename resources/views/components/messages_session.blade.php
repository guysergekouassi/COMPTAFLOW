{{--
    Messages renvoyés par le serveur après un envoi de formulaire :
    succès, erreur, information, et erreurs de validation (en français).
    Sans ce bloc, une page de configuration rechargée ne disait rien.
--}}
@foreach (['success' => ['alert-success', 'bx-check-circle'], 'info' => ['alert-info', 'bx-info-circle'], 'warning' => ['alert-warning', 'bx-error'], 'error' => ['alert-danger', 'bx-error-circle']] as $cle => [$classe, $icone])
    @if (session($cle))
        <div class="alert {{ $classe }} alert-dismissible fade show mb-4 rounded-xl border-0 shadow-sm" role="alert" data-message-session="{{ $cle }}">
            <div class="d-flex align-items-center">
                <i class="bx {{ $icone }} me-2 fs-4"></i>
                <div>{{ session($cle) }}</div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
        </div>
    @endif
@endforeach

@if (isset($errors) && $errors->any())
    <div class="alert alert-danger alert-dismissible fade show mb-4 rounded-xl border-0 shadow-sm" role="alert" data-message-session="validation">
        <div class="d-flex align-items-start">
            <i class="bx bx-error-circle me-2 fs-4"></i>
            <div>
                @if ($errors->count() === 1)
                    {{ $errors->first() }}
                @else
                    <ul class="mb-0 ps-3">
                        @foreach ($errors->all() as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
    </div>
@endif

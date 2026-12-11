<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Degree Planner')</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/responsive.css') }}">
    <link rel="stylesheet" href="{{ asset('css/student.css') }}">
    <link rel="stylesheet" href="{{ asset('css/nav.css') }}?v={{ filemtime(public_path('css/nav.css')) }}">
    <script src="{{ asset('js/theme.js') }}"></script>
</head>

<body>
    <!-- Header: slim header for admin and advisor pages, browse header everywhere else -->
    @hasSection('slimHeader')
        @include('partials.header-admin')
    @else
        @include('partials.header-browse')
    @endif

    <main class="@hasSection('slimHeader') main--admin @endif">
        @yield('content')
    </main>
    <script>
        // Save scroll position before submitting forms
        document.addEventListener('submit', function (event) {
            sessionStorage.setItem('pageScroll', window.scrollY);
        });

        document.addEventListener('click', function (event) {
            const link = event.target.closest(
                '.pagination a, .button-links, .button-links-primary, .button-links-danger'
            );

            if (link && link.tagName === 'A') {
                sessionStorage.setItem('pageScroll', window.scrollY);
            }
        });

        window.addEventListener('load', function () {
            const savedPosition = sessionStorage.getItem('pageScroll');

            if (savedPosition !== null) {
                window.scrollTo(0, parseInt(savedPosition, 10));
                sessionStorage.removeItem('pageScroll');
            }
        });


        document.addEventListener('DOMContentLoaded', function () {
            const modal = document.getElementById('confirm-modal');
            const title = document.getElementById('confirm-title');
            const message = document.getElementById('confirm-message');
            const cancel = document.getElementById('confirm-cancel');
            const accept = document.getElementById('confirm-accept');

            let pendingForm = null;
            let pendingSubmitter = null;

            // Display the confirmation modal.
            function showConfirmation(form, button = null) {
                pendingForm = form;
                pendingSubmitter = button;

                const settings = button || form;

                title.textContent =
                    settings.dataset.confirmTitle || 'Confirm Action';

                message.textContent =
                    settings.dataset.confirm || form.dataset.confirm;

                accept.textContent =
                    settings.dataset.confirmButton || 'Confirm';

                accept.classList.toggle(
                    'confirm-delete',
                    settings.dataset.confirmDanger !== 'false'
                );

                modal.showModal();
            }

            // Handle form submissions.
            document.addEventListener('submit', function (event) {
                const form = event.target;
                const button = event.submitter;

                // Check whether the form or submit button has confirmation settings.
                if (!form.matches('[data-confirm]') && !button?.matches('[data-confirm]')) {
                    return;
                }

                if (form.dataset.confirmed === 'true') {
                    delete form.dataset.confirmed;
                    return;
                }

                event.preventDefault();

                showConfirmation(
                    form,
                    button?.matches('[data-confirm]') ? button : null
                );
            });

            // Handle buttons with their own confirmation messages.
            document.addEventListener('click', function (event) {
                const button = event.target.closest('button[data-confirm]');

                if (!button || button.type === 'submit') {
                    return;
                }

                event.preventDefault();

                showConfirmation(button.form, button);
            });

            // Cancel.
            cancel.addEventListener('click', function () {
                modal.close();
                pendingForm = null;
                pendingSubmitter = null;
            });

            // Confirm.
            accept.addEventListener('click', function () {
                if (!pendingForm) return;

                const form = pendingForm;
                const submitter = pendingSubmitter;

                pendingForm = null;
                pendingSubmitter = null;

                form.dataset.confirmed = 'true';
                modal.close();

                form.requestSubmit(submitter || undefined);
            });

            // Escape key.
            modal.addEventListener('close', function () {
                pendingForm = null;
                pendingSubmitter = null;
            });
        });
    </script>

    <dialog id="confirm-modal" class="confirm-modal">
        <div class="confirm-modal-content">
            <h2 id="confirm-title">Confirm Action</h2>

            <p id="confirm-message">
                Are you sure you want to continue?
            </p>

            <div class="confirm-modal-buttons">
                <button type="button" id="confirm-cancel" class="confirm-cancel">
                    Cancel
                </button>

                <button type="button" id="confirm-accept" class="confirm-delete">
                    Delete
                </button>
            </div>
        </div>
    </dialog>

</body>

</html>
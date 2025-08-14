<!DOCTYPE html>
<html>
    <head>
        <title>TG Board Master</title>
        <meta charset="utf-8"/>
        <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0"/>
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <script>
            const REVERB_APP_KEY = "<?= env('VITE_REVERB_APP_KEY'); ?>";
            const REVERB_HOST = "<?= env('VITE_REVERB_HOST'); ?>";
            const REVERB_PORT = "<?= env('VITE_REVERB_PORT'); ?>";
            const REVERB_SCHEME = "<?= env('VITE_REVERB_SCHEME'); ?>";
        </script>
        @vite('resources/js/app.js')
        @inertiaHead
    </head>
    <body>
        @routes('admin')
        @inertia
    </body>
</html>

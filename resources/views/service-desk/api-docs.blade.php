<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Service Desk Mobile API Documentation</title>
    <link rel="stylesheet" href="{{ asset('plugins/swagger-ui/swagger-ui.css') }}">
    <style>
        body { margin: 0; background: #fafafa; }
        .docs-header { padding: 14px 24px; background: #1b2942; font-family: sans-serif; }
        .docs-header a { color: #fff; text-decoration: none; }
    </style>
</head>
<body>
    <header class="docs-header"><a href="{{ route('service-desk.index') }}">&#8592; Service Desk</a></header>
    <div id="swagger-ui"></div>
    <script src="{{ asset('plugins/swagger-ui/swagger-ui-bundle.js') }}"></script>
    <script>
        SwaggerUIBundle({
            url: @json(route('service-desk.api-docs.specification')),
            dom_id: '#swagger-ui',
            deepLinking: true,
            validatorUrl: null,
            persistAuthorization: false
        });
    </script>
</body>
</html>

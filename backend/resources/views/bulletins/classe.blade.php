<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Bulletins de notes - {{ $classe->libelle }}</title>
    <style>
        .page-break {
            page-break-after: always;
        }
    </style>
</head>
<body>
    @foreach($bulletins as $index => $bulletin)
        <div class="{{ !$loop->last ? 'page-break' : '' }}">
            @include('bulletins.bulletin', ['bulletin' => $bulletin])
        </div>
    @endforeach
</body>
</html>

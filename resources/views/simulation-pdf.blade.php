<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<title>PrepAI · Simulado {{ $simulation->id }}</title>
<style>
    @page { margin: 42pt 48pt 49pt; }
    body { color: #2e1c24; font: 10pt/1.42 "DejaVu Sans", sans-serif; }
    h1 { font-size: 21pt; margin: 9pt 0 4pt; }
    h2 { font-size: 18pt; margin: 10pt 0; }
    h3 { font-size: 10pt; margin: 15pt 0 3pt; page-break-after: avoid; }
    p { margin: 3pt 0 5pt; overflow-wrap: break-word; white-space: pre-wrap; }
    .brand { font-size: 13pt; font-weight: bold; color: #822747; }
    .meta { color: #66525c; margin-bottom: 12pt; }
    .tag { color: #651b36; font-size: 9pt; }
    .answer { padding-left: 12pt; }
    .question-compact { page-break-inside: avoid; }
    .key { page-break-before: always; }
    table { width: 100%; border-collapse: collapse; }
    th, td { padding: 4pt 9pt; border-bottom: 1px solid #ecdee4; text-align: left; }
    th { background: #f9eaf0; }
</style>
</head>
<body>
<div class="brand">PrepAI</div>
<h1>Simulado {{ $simulation->configuration['court'] }}</h1>
<div class="meta">
    {{ $simulation->configuration['notice'] }} · {{ $simulation->configuration['year'] }}
    <br>{{ $simulation->total }} questões · {{ (int) ceil($simulation->duration / 60) }} min estimados
    <br>{{ implode(' · ', $simulation->configuration['subjects']) }}
</div>
@if($simulation->configuration['demo'])
    <div class="tag">Material demonstrativo · Questões fictícias de autoria da demo PrepAI</div>
@endif
@foreach($simulation->questions as $question)
    @php
        $text = $question->snapshot['statement'].implode(' ', array_column($question->snapshot['options'], 'body'));
        $compact = mb_strlen($text) <= 1100 && substr_count($text, "\n") <= 14;
    @endphp
    <div @class(['question-compact' => $compact])>
    <h3>{{ $question->position }}. {{ $question->snapshot['subject'] }}</h3>
    <p>{{ $question->snapshot['statement'] }}</p>
    @foreach($question->snapshot['options'] as $option)
        <p class="answer"><strong>{{ chr(64 + $option['position']) }}.</strong> {{ $option['body'] }}</p>
    @endforeach
    </div>
@endforeach
<div class="key">
    <div class="brand">PrepAI</div>
    <h2>Gabarito</h2>
    <table>
        <thead><tr><th>Questão</th><th>Alternativa</th></tr></thead>
        <tbody>
        @foreach($simulation->questions as $question)
            <tr><td>{{ $question->position }}</td><td>{{ isset($question->snapshot['correct']) ? chr(64 + $question->snapshot['correct']) : 'Indisponível' }}</td></tr>
        @endforeach
        </tbody>
    </table>
</div>
</body>
</html>

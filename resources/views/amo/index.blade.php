<!DOCTYPE html>
<html>
<head>
    <title>AmoCRM Test</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>
<h1>AmoCRM Test</h1>

<p>Количество тестовых записей: <span id="contact-count">{{ $count ?? 0 }}</span></p>

@if(session('message'))
    <p style="color:green;">{{ session('message') }}</p>
@endif

<!-- Кнопка для генерации контактов -->
<form method="POST" action="{{ route('generate') }}">
    @csrf
    <button type="submit">Создать 100000 контактов в БД</button>
</form>

<!-- Создание дубликатов с вводом количества -->
<form id="duplicate-form">
    @csrf
    <label for="duplicate-count">Количество дубликатов:</label>
    <input type="number" id="duplicate-count" name="count" value="1000" min="1">
    <button type="button" id="duplicate-btn">Создать дубликаты</button>
</form>

<!-- Кнопка для поиска дублей -->
<form method="POST" action="{{ route('find-duplicates') }}">
    @csrf
    <button type="submit">Найти дубли</button>
</form>

<!-- Кнопка для отправки контактов в AmoCRM -->
<form method="POST" action="{{ route('send') }}">
    @csrf
    <button type="submit">Отправить контакты в AmoCRM</button>
</form>

<div id="duplicates-result" style="margin-top:20px;"></div>

<script>
    $(document).ready(function() {

        // Обработка кнопки создания дубликатов
        $('#duplicate-btn').click(function() {
            let count = $('#duplicate-count').val(); // берём значение из input
            $.post("{{ route('generate-duplicates') }}", {
                _token: $('meta[name="csrf-token"]').attr('content'),
                count: count
            }, function(data){
                alert(data.message);
            });
        });

        // Автообновление количества записей каждые 5 секунд
        setInterval(function(){
            $.get("{{ url('/') }}", function(html){
                const count = $(html).find('#contact-count').text();
                $('#contact-count').text(count);
            });
        }, 5000);

    });
</script>

</body>
</html>

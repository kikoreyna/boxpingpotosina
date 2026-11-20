<!DOCTYPE html>
<html lang="<?= config('app','lang') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" integrity="sha384-xOolHFLEh07PJGoPkLv1IbcEPTNtaed2xpHsD9ESMhqIYd0nLMwNLD69Npy4HI+N" crossorigin="anonymous">
    <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.6.3/css/all.css" integrity="sha384-UHRtZLI+pbxtHCWp1t77Bi1L4ZtiqrqD80Kn4Z8NTSRyMA2Fd33n5dQ8lWUE00s/" crossorigin="anonymous">    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
    <link rel="icon" href="<?= asset('img/icon-app.png') ?>">
    <title>Boxping | <?= config('app','name') ?></title>
</head>
<body class="bg-light mb-3">
    <?php $template->insert('layouts/navbar') ?>
    <?php if( session_has('user') && session_get('user', 'type') === 'documentador' ): ?>
    <?php $documenterTasks = (new \Models\Task)->withRelations(['user_id' => session_get('user', 'id'), 'status' => 'pendiente']) ?>
    <?php $template->insert('partials/documenter_pending_tasks', ['tasks' => $documenterTasks]) ?>
    <?php endif ?>
    
    <div class="container-fluid">
        <?= $template->space('content') ?>
    </div>

    <?php $template->insert('modals/search') ?>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js" integrity="sha512-v2CJ7UaYy4JwqLDIrZUI/4hqeoQieOmAZNXBeQyjo21dadnwR+8ZaIJVT8EE2iyI61OV8e6M8PP2/4hpQINQ/g==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-Fy6S3B9q64WdZWQUiU+q4/2Lc9npb8tCaSX9FK7E8HnRr0Jz8D6OP9dO5Vg3Q9ct" crossorigin="anonymous"></script>
    <script src="<?= asset('js/app.js?v=1.3') ?>"></script>
    <script src="<?= asset('js/history.js?v=1.0') ?>"></script>
</body>
</html>
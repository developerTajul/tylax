<!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Let's create portfolio</title>
    </head>
    <body>
        <h3>Let's create portfolio</h3>
        <form action="<?php echo url('portfolios.store'); ?>" method="post">
            <label for="title">Title:</label><br>
            <input type="text" id="title" name="title"><br><br>

            <label for="context">Context:</label><br>
            <textarea id="context" name="context"></textarea><br><br>

            <button type="submit">Create Portfolio</button>
        </form>
    </body>
</html>
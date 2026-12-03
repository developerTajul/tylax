<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <link rel="stylesheet" href="<?php echo asset_url('css/style.css'); ?>">
</head>
<body>
    <h2>this is portfolios</h2>
    <h4>
        
        <?php  
        echo "<pre>";
        print_r($singlePortfolio); 
        echo "</pre>";
        ?>
    </h4>
    <ul>
        <?php foreach ($portfolios as $portfolio): ?>
            <li>
                <strong>ID:</strong> <?php echo $portfolio->id; ?> <br>
                <strong>Title:</strong> <?php echo $portfolio->title; ?> <br>
                <strong>Content:</strong> <?php echo $portfolio->context; ?>
            </li>
            <hr>
        <?php endforeach; ?>
    </ul>
</body>
</html>
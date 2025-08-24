jQuery(document).ready(function($){
    var $ticker = $('#hashlytics-whale-ticker');
    if ($ticker.length) {
        // Clone ticker content for infinite scroll
        var $content = $ticker.children().clone();
        $ticker.append($content);

        // Pause/resume animation on hover
        $ticker.on('mouseenter', function(){
            $(this).css('animation-play-state', 'paused');
        }).on('mouseleave', function(){
            $(this).css('animation-play-state', 'running');
        });

        // Click handler for transaction items
        $ticker.on('click', '.whale-transaction', function(){
            var hash = $(this).data('hash');
            if (hash) {
                window.open('https://www.blockchain.com/explorer/transactions/' + hash, '_blank');
            }
        });

        // Auto-refresh every hour
        setInterval(function(){
            $.ajax({
                url: window.location.href,
                complete: function(){
                    location.reload();
                }
            });
        }, 3600000);
    }
});

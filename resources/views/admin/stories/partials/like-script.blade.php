<script>
$(document).on('click', '.like-btn', function() {
    const $btn = $(this);
    const id = $btn.data('id');
    const liked = $btn.hasClass('btn-danger');
    const url = liked ? `/admin/stories/${id}/unlike` : `/admin/stories/${id}/like`;

    $.post(url, {_token: "{{ csrf_token() }}"}, function(res) {
        if (res.status == 1) {
            $btn.toggleClass('btn-danger btn-outline-danger', !liked)
                .find('i').toggleClass('ri-heart-fill ri-heart-line', !liked);
            $btn.find('.like-count').text(res.total_likes);
            toastr[liked ? 'info' : 'success'](liked ? 'Unliked' : 'Liked');
        }
    });
});
</script>

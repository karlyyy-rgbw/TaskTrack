<?php

use TaskTrack\Support\Session;
use TaskTrack\Support\View;
?>
<input type="hidden" name="_csrf" value="<?= View::escape(Session::csrfToken()) ?>">

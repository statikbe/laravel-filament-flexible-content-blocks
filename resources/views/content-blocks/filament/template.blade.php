@if ($template)
    <div class="content-block content-block--template">
        @include($template, ['record' => $record])
    </div>
@endif

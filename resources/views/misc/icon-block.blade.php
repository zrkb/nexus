@if ($media->isImage()) 
	<div class="user-avatar rounded me-2"
		style="background-image: url('{{ $media->getUrl() }}');">
		&nbsp;
	</div>
@else
	<div class="file-icon me-2">
		<img src="/img/file-icon.svg" alt="{{ $media->name }}">
	</div>
@endif
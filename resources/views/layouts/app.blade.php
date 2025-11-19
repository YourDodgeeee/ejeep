<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
	<title>{{ config('app.name') }}</title>

	<!-- Global stylesheets -->
	<link href="{{ url('assets/fonts/inter/inter.css') }}" rel="stylesheet" type="text/css">
	<link href="{{ url('assets/icons/phosphor/styles.min.css') }}" rel="stylesheet" type="text/css">
	<link href="{{ url('assets/css/ltr/all.min.css') }}" id="stylesheet" rel="stylesheet" type="text/css">
	<!-- /global stylesheets -->

	<!-- Core JS files -->
	<script src="{{ url('assets/demo/demo_configurator.js') }}"></script>
	<script src="{{ url('assets/js/bootstrap/bootstrap.bundle.min.js') }}"></script>
	<!-- /core JS files -->

	<script src="{{ url('assets/js/app.js') }}"></script>
	<script src="{{ url('assets/demo/pages/dashboard.js') }}"></script>
	<script src="{{ url('assets/demo/charts/pages/dashboard/streamgraph.js') }}"></script>
	<!-- /theme JS files -->
</head>
<body>
	@include('layouts.core.header')
	<div class="page-content">
		@include('layouts.core.sidebar')
		<div class="content-wrapper">
			<div class="content-inner">
				<div class="page-header page-header-light shadow">
					<div class="page-header-content d-lg-flex">
						<div class="d-flex">
							@php
								$pageTitle = trim($__env->yieldContent('page-title', 'Dashboard'));
								$pageSubtitle = trim($__env->yieldContent('page-subtitle', 'System overview'));
							@endphp
							<h4 class="page-title mb-0">
								{{ $pageTitle }}
								@if ($pageSubtitle !== '')
									- <span class="fw-normal">{{ $pageSubtitle }}</span>
								@endif
							</h4>
							<a href="#page_header" class="btn btn-light align-self-center collapsed d-lg-none border-transparent rounded-pill p-0 ms-auto" data-bs-toggle="collapse">
								<i class="ph-caret-down collapsible-indicator ph-sm m-1"></i>
							</a>
						</div>
					</div>
				</div>
				<div class="content">
					@yield('content')
				</div>
			</div>
		</div>
	</div>
</body>
</html>
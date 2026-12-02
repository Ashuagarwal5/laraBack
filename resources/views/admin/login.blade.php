@php($siteSettingList=App\WebsiteSetting::getWebsiteSettingAdmin())
<!DOCTYPE html>
<html lang="en">

<head>
	<meta charset="utf-8">
	<title>Login</title>
	<link href="{{asset('assets/default/img/favicon.ico')}}" rel="icon" />

	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<!-- global level css -->
	<link href="{{asset('css/bootstrap.min.css')}}" rel="stylesheet" />
	<!-- end of global level css -->
	<link href="https://fonts.googleapis.com/css?family=Lato" rel="stylesheet" />
	<style>
		html {
			background: #0b0b0b;
		}

		body {
			margin: 0;
			background: transparent;
			font-family: 'Lato', sans-serif;
		}

		/* A fixed layer instead of a body background, so the image always covers
		   the whole screen (no white strip below the form on tall phones). */
		body::before {
			content: '';
			position: fixed;
			top: 0;
			right: 0;
			bottom: 0;
			left: 0;
			z-index: -1;
			background: #0b0b0b url("{{asset('assets/admin/background.jpg')}}") center center no-repeat;
			background-size: cover;
		}

		.login-page {
			display: flex;
			flex-direction: column;
			min-height: 100vh;
			min-height: 100dvh;
			padding: 24px 16px;
			box-sizing: border-box;
		}

		/* margin:auto centres the card, and still lets the page scroll from the
		   top when the screen is shorter than the card (phone held sideways). */
		.login-card {
			width: 100%;
			max-width: 420px;
			margin: auto;
			overflow: hidden;
			border-radius: 8px;
			background: rgba(38, 38, 38, 0.77);
		}

		.login-logo {
			display: flex;
			justify-content: center;
			padding: 28px 16px;
			background: #343a40;
		}

		.login-logo img {
			width: 180px;
			max-width: 70%;
			height: auto;
		}

		.login-form {
			padding: 24px 24px 28px;
		}

		.login-form label {
			display: block;
			margin-bottom: 6px;
			color: #fff;
			font-size: 15px;
		}

		.field {
			position: relative;
		}

		.field input {
			display: block;
			width: 100%;
			height: 48px;
			box-sizing: border-box;
			padding: 10px 14px 10px 42px;
			border: 1px solid #b2b2b2;
			border-radius: 4px;
			background: transparent;
			color: #fff;
			/* 16px or larger stops iOS zooming in when the field is focused */
			font-size: 16px;
			outline: none;
		}

		.field input::placeholder {
			color: #bebcbc;
		}

		.field input:focus {
			border-color: #fff;
			box-shadow: 0 0 8px rgba(229, 103, 23, 0.6);
		}

		/* keep the browser's autofill from painting the fields white */
		.field input:-webkit-autofill {
			-webkit-text-fill-color: #fff;
			transition: background-color 9999s ease-out;
		}

		.field #password {
			padding-right: 48px;
		}

		.field-icon {
			position: absolute;
			left: 14px;
			top: 50%;
			width: 18px;
			height: 18px;
			transform: translateY(-50%);
			color: #fff;
			pointer-events: none;
		}

		.password-toggle {
			position: absolute;
			right: 2px;
			top: 2px;
			display: flex;
			align-items: center;
			justify-content: center;
			width: 44px;
			height: 44px;
			padding: 0;
			border: none;
			background: none;
			color: #bbb;
			cursor: pointer;
		}

		.password-toggle:hover {
			color: #fff;
		}

		.password-toggle svg {
			width: 18px;
			height: 18px;
		}

		.password-toggle .eye-closed,
		.password-toggle.is-visible .eye-open {
			display: none;
		}

		.password-toggle.is-visible .eye-closed {
			display: block;
		}

		.login-submit {
			display: block;
			width: 100%;
			min-height: 50px;
			margin-top: 32px;
			border: 1px solid #b2b2b2;
			border-radius: 4px;
			background: transparent;
			color: #fff;
			font-size: 18px;
			cursor: pointer;
			-webkit-appearance: none;
		}

		.login-submit:hover,
		.login-submit:focus {
			border-color: #dc3545;
			background: #dc3545;
		}

		.login-form .alert {
			font-size: 14px;
			word-wrap: break-word;
		}

		.login-form .alert .close {
			margin-left: 8px;
			cursor: pointer;
		}

		.login-form .help-block,
		.login-form .formmessage {
			display: block;
			margin: 6px 0 0;
			color: #ff6b6b !important;
			font-size: 13px;
		}

		/* tablets, laptops and desktops */
		@media (min-width: 768px) {
			.login-card {
				max-width: 460px;
			}

			.login-form {
				padding: 30px 40px 36px;
			}
		}

		/* short screens: phones held sideways */
		@media (max-height: 520px) {
			.login-page {
				padding-top: 12px;
				padding-bottom: 12px;
			}

			.login-logo {
				padding: 10px;
			}

			.login-logo img {
				width: 120px;
			}

			.login-form {
				padding-top: 12px;
				padding-bottom: 14px;
			}

			.login-form .form-group {
				margin-bottom: 8px;
			}

			.field input {
				height: 44px;
			}

			.password-toggle {
				top: 0;
			}

			.login-submit {
				min-height: 44px;
				margin-top: 14px;
			}
		}
	</style>

</head>

<body>
	<main class="login-page">
		<div class="login-card">
			<div class="login-logo">
				<img src="{{asset('img/laranzaWhiteLogo.png')}}" alt="Laranza">
			</div>
			<form id="adm_login" class="ajax_form login-form" action="{{route('admin.signin')}}" autocomplete="on" method="post" role="form">

				<!-- Notifications -->
				<div class="alert" role="alert" style="display:none;">
					<span class="close">×</span>
					<span class="ajax_message"> </span>
				</div>

				<!-- CSRF Token -->
				<input type="hidden" name="_token" value="{{csrf_token()}}" />

				<div class="form-group {{$errors->first('email', 'has-error')}}">
					<label for="email">E-mail</label>
					<div class="field">
						<svg class="field-icon" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
							<circle cx="12" cy="7" r="5" />
							<path d="M2 22c0-5 4.5-8 10-8s10 3 10 8Z" />
						</svg>
						<input id="email" name="email" required type="email" placeholder="E-mail" autocomplete="username" value="{{ old('email') }}" />
					</div>
					{!! $errors->first('email', '<span class="help-block">:message</span>') !!}
				</div>
				<div class="form-group {{$errors->first('password', 'has-error')}}">
					<label for="password">Password</label>
					<div class="field">
						<svg class="field-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
							<circle cx="7.5" cy="15.5" r="4.5" />
							<path d="M10.7 12.3 21 2m-5 5 3 3" />
						</svg>
						<input id="password" name="password" required type="password" placeholder="eg. X8df!90EO" autocomplete="current-password" />
						<button type="button" class="password-toggle" id="toggle_password" tabindex="-1" aria-label="Show password">
							<svg class="eye-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
								<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8Z" />
								<circle cx="12" cy="12" r="3" />
							</svg>
							<svg class="eye-closed" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
								<path d="M17.94 17.94A10.94 10.94 0 0 1 12 20c-7 0-11-8-11-8a20.3 20.3 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a20.3 20.3 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24" />
								<path d="M1 1l22 22" />
							</svg>
						</button>
					</div>
					{!! $errors->first('password', '<span class="help-block">:message</span>') !!}
				</div>
				<input type="submit" value="LOGIN NOW!" class="login-submit" />

			</form>
		</div>
	</main>
	<!-- global js -->
	<script src="{{asset('assets/admin/js/jquery-1.11.1.min.js')}}" type="text/javascript"></script>
	<!-- Bootstrap -->
	<script src="{{asset('assets/admin/js/bootstrap.min.js')}}" type="text/javascript"></script>
	<!-- end of global js -->
	<script src="{{asset('assets/admin/js/jquery.form.js')}}" type="text/javascript"></script>



	<script>
		$(document).ready(function() {
			$('.close').click(function() {
				$(".alert").hide();
			});
		});
		// Bound outside document.ready so an error in another page-ready
		// handler (jQuery 1.x stops the rest) can't disable the eye button.
		$(document).on('click', '#toggle_password', function() {
			var $input = $('#password');
			var isHidden = $input.attr('type') === 'password';
			$input.attr('type', isHidden ? 'text' : 'password');
			$(this).toggleClass('is-visible', isHidden);
			$(this).attr('aria-label', isHidden ? 'Hide password' : 'Show password');
		});
		$(document).on("submit", ".ajax_form", function(event) {
			var posturl = $(this).attr('action');
			var callbackFunction = $(this).attr('data-callback_function');
			if (callbackFunction) {
				if (callbackForm() == false) {
					return false;
				}
			}
			var formid = '#' + $(this).attr('id');
			$(this).ajaxSubmit({
				url: posturl,
				dataType: 'json',
				type: "POST",
				beforeSend: function() {
					$(formid).find('.formmessage').remove();
					$(".submit").attr("disabled", 'disabled');
					$(formid).find('.alert').removeClass('alert-info').removeClass('alert-success').removeClass('alert-danger').fadeIn(200);
					$(formid).find('.alert').addClass('alert-info');
					$(formid).find('.alert').show();
					$(formid).find('.ajax_message').html('<strong>Please Wait! </strong>Your action is in proccess...');
				},
				success: function(response) {
					$(".submit").removeAttr("disabled", 'disabled');
					$(formid).find('.alert').removeClass('alert-info').removeClass('alert-success').removeClass('alert-danger').fadeOut(200);
					$(formid).find('.form-group').removeClass('has-error');

					if (response.messageNot) {
						$(formid).find('.alert').removeClass('alert-success').removeClass('alert-danger').fadeOut(100);
					} else {
						$(formid).find('.alert').removeClass('alert-info').removeClass('alert-success').removeClass('alert-danger').fadeOut(200);
						if (response.status == "success") {
							$(formid).find('.alert').fadeIn();
							$(formid).find('.alert').addClass('alert-success').children('.ajax_message').html(response.success_msg);
						} else {

							$(formid).find('.alert').fadeIn();
							$(formid).find('.alert').addClass('alert-danger').children('.ajax_message').html(response.error_msg);
							$.each(response.errorArray, function(key, value) {
								console.log(key + " => " + value);
								var msg = '<label class="error formmessage ' + key + '" for="' + key + '"  style="color:red">' + value + '</label>';

								$(formid).find('input[name="' + key + '"], select[name="' + key + '"],textarea[name="' + key + '"]').closest('.form-group').addClass('has-error');

								// below the whole field, so the icons inside it stay centred
								$(formid).find('input[name="' + key + '"], select[name="' + key + '"],textarea[name="' + key + '"]').addClass('inputTxtError').parent().after(msg);
							});


						}
					}

					if (response.loginstatus == 'success') {
						window.location.href = response.url;
					}

					if (response.slideToTop) {
						$('html, body').animate({
							scrollTop: $(formid).offset().top - 290
						}, 800);
					}
					if (response.url)
						window.location.href = response.url;
					if (response.selfReload)
						window.location.reload();
					if (response.status == 'success') {
						$(formid)[0].reset();
					}
					if (response.redirect == 'yes') {
						window.location.href = response.redirectUrl;
					}
				},
				error: function(response) {
					alert('Server Error !');
				}
			});
			return false;
		});
	</script>
</body>

</html>

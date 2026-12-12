<script>
	import { page } from '$app/state';
	import { base, assets } from '$app/paths';
	import { afterNavigate } from '$app/navigation';

	let menuOpen = $state(false);

	const links = [
		{ href: '/', label: 'Těrlická plachta 2027', exact: true },
		{ href: '/historie', label: 'Historie', exact: false },
		{ href: '/registrace', label: 'Registrace', exact: true },
		{ href: '/kontakt', label: 'Kontakt', exact: true }
	];

	/** @param {{ href: string, exact: boolean }} link */
	function isActive(link) {
		const path = page.url.pathname;
		return link.exact ? path === base + link.href : path.startsWith(base + link.href);
	}

	afterNavigate(() => {
		menuOpen = false;
	});

	/** @param {KeyboardEvent} e */
	function onKeydown(e) {
		if (e.key === 'Escape') menuOpen = false;
	}
</script>

<svelte:window onkeydown={onKeydown} />

<header>
	<div id="logo_block">
		<a href={base + '/'}>
			<img src={assets + '/logos/logo.svg'} id="logo" alt="Logo" />
			<img src={assets + '/logos/logomobile.svg'} id="mobile_logo" alt="Logo Mobile" />
		</a>
	</div>

	<div id="menu_block">
		<nav id="menu_web">
			{#each links as link, i}
				{#if i > 0}<span class="sep">|</span>{/if}
				<a href={base + link.href} class:active={isActive(link)}>{link.label}</a>
			{/each}
		</nav>
	</div>
</header>

<!-- Mobilní plovoucí menu (FAB) -->
{#if menuOpen}
	<!-- svelte-ignore a11y_click_events_have_key_events, a11y_no_static_element_interactions -->
	<div class="backdrop" onclick={() => (menuOpen = false)}></div>
{/if}

<div class="fab_wrap">
	<nav id="menu_mob" class:open={menuOpen} aria-hidden={!menuOpen}>
		{#each links as link}
			<a
				href={base + link.href}
				class:active={isActive(link)}
				tabindex={menuOpen ? 0 : -1}>{link.label}</a
			>
		{/each}
	</nav>

	<button
		class="fab"
		class:open={menuOpen}
		aria-label={menuOpen ? 'Zavřít menu' : 'Otevřít menu'}
		aria-expanded={menuOpen}
		aria-controls="menu_mob"
		onclick={() => (menuOpen = !menuOpen)}
	>
		<span></span>
		<span></span>
		<span></span>
	</button>
</div>

<style>
	#logo_block {
		text-align: center;
		padding: 20px 0;
	}
	#logo,
	#mobile_logo {
		width: 100%;
		max-width: 1180px;
		margin: 0 auto;
	}
	#logo {
		filter: invert(83%) sepia(82%) saturate(1620%) hue-rotate(140deg) brightness(86%) contrast(86%);
	}
	#mobile_logo {
		display: none;
		filter: invert(83%) sepia(82%) saturate(1620%) hue-rotate(140deg) brightness(86%) contrast(86%);
	}

	#menu_block {
		text-align: center;
		margin-bottom: 30px;
	}

	#menu_web {
		display: flex;
		justify-content: center;
		align-items: center;
		gap: 15px;
		font-size: 1.5rem;
	}

	a {
		color: #dadfe4;
		text-decoration: none;
		transition: color 0.2s;
	}

	a:hover {
		color: #45cece;
	}

	a.active {
		color: #45cece;
		font-weight: bold;
	}

	.sep {
		color: #dadfe4;
	}

	/* FAB – na desktopu skrytý */
	.fab_wrap {
		display: none;
	}

	.backdrop {
		position: fixed;
		inset: 0;
		background: rgba(0, 0, 0, 0.45);
		z-index: 900;
	}

	@media (max-width: 800px) {
		#logo {
			display: none;
		}
		#mobile_logo {
			display: block;
			max-width: 300px;
		}
		#menu_block {
			display: none;
		}

		.fab_wrap {
			display: flex;
			flex-direction: column;
			align-items: flex-end;
			gap: 12px;
			position: fixed;
			right: 16px;
			bottom: calc(16px + env(safe-area-inset-bottom));
			z-index: 1000;
		}

		.fab {
			display: flex;
			flex-direction: column;
			justify-content: space-between;
			width: 56px;
			height: 56px;
			padding: 18px 16px;
			border: none;
			border-radius: 50%;
			background: #45cece;
			box-shadow: 0 4px 12px rgba(0, 0, 0, 0.35);
			cursor: pointer;
			transition: transform 0.2s ease;
		}

		.fab:active {
			transform: scale(0.94);
		}

		.fab span {
			display: block;
			height: 3px;
			width: 100%;
			background: #303b4a;
			border-radius: 2px;
			transition:
				transform 0.25s ease,
				opacity 0.2s ease;
		}

		.fab.open span:nth-child(1) {
			transform: translateY(8.5px) rotate(45deg);
		}
		.fab.open span:nth-child(2) {
			opacity: 0;
		}
		.fab.open span:nth-child(3) {
			transform: translateY(-8.5px) rotate(-45deg);
		}

		#menu_mob {
			display: flex;
			flex-direction: column;
			min-width: 230px;
			background: #303b4a;
			border: 1px solid #45cece;
			border-radius: 12px;
			box-shadow: 0 6px 20px rgba(0, 0, 0, 0.4);
			font-size: 1.15rem;
			overflow: hidden;
			transform-origin: bottom right;
			transform: scale(0.85) translateY(10px);
			opacity: 0;
			visibility: hidden;
			transition:
				transform 0.2s ease,
				opacity 0.2s ease,
				visibility 0.2s;
		}
		#menu_mob.open {
			transform: none;
			opacity: 1;
			visibility: visible;
		}
		#menu_mob a {
			padding: 14px 18px;
			text-align: right;
			border-bottom: 1px solid rgba(218, 223, 228, 0.15);
		}
		#menu_mob a:last-child {
			border-bottom: none;
		}
	}
</style>

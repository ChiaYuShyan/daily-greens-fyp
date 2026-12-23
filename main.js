function openMenu()
{
	document.getElementById("sideNav").className = "side-nav open";
	document.getElementById("overlay").className = "overlay show";
}

function closeMenu()
{
	document.getElementById("sideNav").className = "side-nav";
	document.getElementById("overlay").className = "overlay";
}

function closeTopbar()
{
	document.getElementById("topbar").style.display = "none";
	document.body.className = "no-topbar";
}

function showCardBox(payment)
{
	let cardBox = document.getElementById("card-box");
	let fpxBox = document.getElementById("fpx-box");
	if (cardBox)
	{
		if (payment == "Credit / Debit Card")
			cardBox.style.display = "block";
		else
			cardBox.style.display = "none";
	}
	if (fpxBox)
	{
		if (payment == "Online Banking (FPX)")
			fpxBox.style.display = "block";
		else
			fpxBox.style.display = "none";
	}
}

function setWalletAmount(value)
{
	let box = document.getElementById("amount");
	if (box)
		box.value = value.toFixed(2);
	syncWalletPreset();
}

function syncWalletPreset()
{
	let box = document.getElementById("amount");
	if (!box)
		return;
	let val = parseFloat(box.value);
	let buttons = document.getElementsByClassName("wallet-preset-btn");
	for (let i = 0; i < buttons.length; i++)
	{
		let num = parseFloat(buttons[i].innerHTML.replace("RM ", ""));
		if (num == val)
			buttons[i].className = "wallet-preset-btn is-active";
		else
			buttons[i].className = "wallet-preset-btn";
	}
	let submitBtn = document.getElementById("walletTopupBtn");
	if (submitBtn)
	{
		if (!isNaN(val) && val >= 1 && val <= 1000)
			submitBtn.innerHTML = "Continue to Top Up RM " + val.toFixed(2) + " &rarr;";
		else
			submitBtn.innerHTML = "Continue to Top Up &rarr;";
	}
}

function setWalletBank(bank)
{
	let sel = document.getElementById("bank");
	if (sel)
		sel.value = bank;
	syncWalletBankChips();
}

function syncWalletBankChips()
{
	let sel = document.getElementById("bank");
	let current = "";
	if (sel)
		current = sel.value;
	let chips = document.getElementsByClassName("wallet-bank-chip");
	for (let i = 0; i < chips.length; i++)
	{
		if (chips[i].innerHTML == current)
			chips[i].className = "wallet-bank-chip is-active";
		else
			chips[i].className = "wallet-bank-chip";
	}
}

function keepPlace()
{
	sessionStorage.setItem("place", window.scrollY);
	sessionStorage.setItem("placePage", location.pathname);
}

let place = sessionStorage.getItem("place");
if (place != null && sessionStorage.getItem("placePage") == location.pathname)
	window.scrollTo(0, place);
sessionStorage.removeItem("place");

let toasts = document.getElementsByClassName("toast");
if (toasts.length > 0)
{
	setTimeout(function () { toasts[0].className = "toast"; }, 3000);
}

let slideNumber = 0;

function showSlide(number)
{
	let slides = document.getElementsByClassName("hero-slide");
	let dots = document.getElementsByClassName("hero-dot");
	if (slides.length == 0)
		return;

	slideNumber = number;
	if (slideNumber >= slides.length)
		slideNumber = 0;
	if (slideNumber < 0)
		slideNumber = slides.length - 1;

	for (let i = 0; i < slides.length; i++)
	{
		slides[i].className = "hero-slide";
		dots[i].className = "hero-dot";
	}
	slides[slideNumber].className = "hero-slide is-active";
	dots[slideNumber].className = "hero-dot is-active";
}

function nextSlideAuto()
{
	showSlide(slideNumber + 1);
	setTimeout(nextSlideAuto, 5000);
}

if (document.getElementsByClassName("hero-slide").length > 0)
{
	setTimeout(nextSlideAuto, 5000);
}

function showMedia(which)
{
	let video = document.getElementById("detailVideo");
	let photo = document.getElementById("detailPhoto");

	if (which == "video")
	{
		video.style.display = "block";
		photo.style.display = "none";
		document.getElementById("thumbVideo").className = "detail-thumb active";
		document.getElementById("thumbPhoto").className = "detail-thumb";
	}
	else
	{
		video.style.display = "none";
		video.pause();
		photo.style.display = "block";
		document.getElementById("thumbVideo").className = "detail-thumb";
		document.getElementById("thumbPhoto").className = "detail-thumb active";
	}
}

function changeQty(amount, maxStock)
{
	let box = document.getElementById("qtyBox");
	let limit = 99;
	if (maxStock > 0)
		limit = maxStock;
	let qty = parseInt(box.value) + amount;
	if (isNaN(qty) || qty < 1)
		qty = 1;
	if (qty > limit)
		qty = limit;
	box.value = qty;
}

function showWalletPayBox(method)
{
	let bankBox = document.getElementById("wallet-bank-box");
	let cardBox = document.getElementById("wallet-card-box");
	let fpxCard = document.getElementById("methodFpxCard");
	let cardCard = document.getElementById("methodCardCard");
	if (!bankBox || !cardBox)
		return;
	if (method == "Credit / Debit Card")
	{
		bankBox.style.display = "none";
		cardBox.style.display = "block";
		if (fpxCard)
			fpxCard.className = "wallet-method-card";
		if (cardCard)
			cardCard.className = "wallet-method-card is-selected";
	}
	else
	{
		bankBox.style.display = "block";
		cardBox.style.display = "none";
		if (fpxCard)
			fpxCard.className = "wallet-method-card is-selected";
		if (cardCard)
			cardCard.className = "wallet-method-card";
	}
}

function copyVoucherCode(code, btn)
{
	if (navigator.clipboard)
	{
		navigator.clipboard.writeText(code);
	}
	if (btn)
	{
		btn.innerHTML = "Copied!";
		setTimeout(function () { btn.innerHTML = "Copy"; }, 1600);
	}
}

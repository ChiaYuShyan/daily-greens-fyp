function showPassword(id)
{
	let box = document.getElementById(id);
	if (box.type == "password")
		box.type = "text";
	else
		box.type = "password";
}

function checkPassword(password)
{
	setRule("ruleLength", password.length >= 8);
	setRule("ruleUpper", password.match(/[A-Z]/) != null);
	setRule("ruleLower", password.match(/[a-z]/) != null);
	setRule("ruleNumber", password.match(/[0-9]/) != null);
	setRule("ruleSymbol", password.match(/[^A-Za-z0-9]/) != null);

	let score = 0;
	if (password.length >= 8)
		score++;
	if (password.match(/[A-Z]/) != null)
		score++;
	if (password.match(/[a-z]/) != null)
		score++;
	if (password.match(/[0-9]/) != null)
		score++;
	if (password.match(/[^A-Za-z0-9]/) != null)
		score++;

	let bar = document.getElementById("passwordBar");
	let text = document.getElementById("passwordBarText");
	bar.style.width = (score * 20) + "%";
	if (password == "")
	{
		text.innerHTML = "";
	}
	else if (score <= 2)
	{
		bar.style.backgroundColor = "#d9534f";
		text.innerHTML = "Weak password";
	}
	else if (score <= 4)
	{
		bar.style.backgroundColor = "#f0ad4e";
		text.innerHTML = "Medium password";
	}
	else
	{
		bar.style.backgroundColor = "#4a9d5b";
		text.innerHTML = "Strong password";
	}
}

function setRule(id, ok)
{
	let line = document.getElementById(id);
	if (ok)
	{
		line.className = "valid";
		line.firstChild.innerHTML = "&#10003;";
	}
	else
	{
		line.className = "";
		line.firstChild.innerHTML = "&#10007;";
	}
}

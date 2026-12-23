let flash = document.getElementsByClassName("admin-flash");
if (flash.length > 0)
{
	setTimeout(function () { flash[0].style.display = "none"; }, 4000);
}

function checkReason(form)
{
	if (form.note.value.trim() == "")
	{
		alert("Please write why the return is rejected - the customer will see it.");
		return false;
	}
	return confirm("Reject this return?");
}

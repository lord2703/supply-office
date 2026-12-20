{{-- Name and designation of the person who asks for the items, printed on the PR and RIS. Needs $requester (the last one used). --}}
<div class="ccis-form-row">
    <div class="ccis-form-group">
        <label for="requesterName">Requested By <span class="ccis-req">*</span></label>
        <input type="text" name="requester_name" id="requesterName" required maxlength="100" autocomplete="off"
               placeholder="Your full name" value="{{ old('requester_name', $requester->requester_name ?? '') }}">
    </div>
    <div class="ccis-form-group">
        <label for="requesterTitle">Designation</label>
        <input type="text" name="requester_title" id="requesterTitle" maxlength="100" autocomplete="off"
               placeholder="e.g. Instructor I" value="{{ old('requester_title', $requester->requester_title ?? '') }}">
    </div>
</div>

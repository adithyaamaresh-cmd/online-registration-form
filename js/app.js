$(function () {
    const $form = $('#registrationForm');
    const $formSection = $('#formSection');
    const $resultSection = $('#resultSection');
    const $formAlert = $('#formAlert');
    const $formAlertList = $('#formAlertList');
    const $submitBtn = $('#submitBtn');
    const $btnText = $submitBtn.find('.btn-text');
    const $btnSpinner = $submitBtn.find('.btn-spinner');
    const $bio = $('#bio');
    const $bioCounter = $('#bioCounter');

    // Limit Date of Birth picker to today's date
    const todayIso = new Date().toISOString().split('T')[0];
    $('#dob').attr('max', todayIso);

    // Live character counter for Statement of Purpose
    function updateBioCounter() {
        const length = $bio.val().length;
        $bioCounter.text(length + ' / 500');
    }
    $bio.on('input', updateBioCounter);

    function setFieldError(inputSelector, errorSelector, message) {
        if (inputSelector) {
            $(inputSelector).addClass('is-invalid');
        }
        $(errorSelector).text(message);
    }

    function clearErrors() {
        $('.is-invalid').removeClass('is-invalid');
        $('.group-invalid').removeClass('group-invalid');
        $('.error-msg').text('');
        $formAlert.addClass('hidden');
        $formAlertList.empty();
    }

    function validateClientSide() {
        clearErrors();
        const errors = [];

        const fullName = $.trim($('#fullName').val());
        const email = $.trim($('#email').val());
        const phone = $.trim($('#phone').val());
        const dob = $.trim($('#dob').val());
        const gender = $('input[name="gender"]:checked').val();
        const address = $.trim($('#address').val());
        const city = $.trim($('#city').val());
        const state = $.trim($('#state').val());
        const postalCode = $.trim($('#postalCode').val());
        const country = $('#country').val();
        const contactMethod = $('input[name="contact_method"]:checked').val();
        const applicationType = $('#applicationType').val();
        const qualification = $('#qualification').val();
        const skillsCount = $('input[name="skills[]"]:checked').length;
        const bio = $.trim($bio.val());
        const termsAccepted = $('#terms').is(':checked');

        if (fullName.length < 2) {
            const msg = 'Full name must be at least 2 characters.';
            setFieldError('#fullName', '#err_fullName', msg);
            errors.push(msg);
        }

        const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
        if (!emailPattern.test(email)) {
            const msg = 'Please enter a valid email address.';
            setFieldError('#email', '#err_email', msg);
            errors.push(msg);
        }

        const digitsOnly = phone.replace(/\D/g, '');
        if (digitsOnly.length < 7 || digitsOnly.length > 15 || !/^[+\d\s\-().]+$/.test(phone)) {
            const msg = 'Please enter a valid phone number (7–15 digits).';
            setFieldError('#phone', '#err_phone', msg);
            errors.push(msg);
        }

        if (!dob) {
            const msg = 'Date of birth is required.';
            setFieldError('#dob', '#err_dob', msg);
            errors.push(msg);
        } else if (dob > todayIso) {
            const msg = 'Date of birth cannot be in the future.';
            setFieldError('#dob', '#err_dob', msg);
            errors.push(msg);
        }

        if (!gender) {
            const msg = 'Please select your gender.';
            $('#genderGroup').addClass('group-invalid');
            setFieldError(null, '#err_gender', msg);
            errors.push(msg);
        }

        if (address.length < 5) {
            const msg = 'Please enter a complete street address.';
            setFieldError('#address', '#err_address', msg);
            errors.push(msg);
        }

        if (city.length < 2) {
            const msg = 'Please enter your city.';
            setFieldError('#city', '#err_city', msg);
            errors.push(msg);
        }

        if (state.length < 2) {
            const msg = 'Please enter your state or province.';
            setFieldError('#state', '#err_state', msg);
            errors.push(msg);
        }

        if (!/^[A-Za-z0-9\s\-]{3,15}$/.test(postalCode)) {
            const msg = 'Please enter a valid postal or ZIP code.';
            setFieldError('#postalCode', '#err_postalCode', msg);
            errors.push(msg);
        }

        if (!country) {
            const msg = 'Please select your country.';
            setFieldError('#country', '#err_country', msg);
            errors.push(msg);
        }

        if (!contactMethod) {
            const msg = 'Please choose a preferred contact method.';
            $('#contactMethodGroup').addClass('group-invalid');
            setFieldError(null, '#err_contactMethod', msg);
            errors.push(msg);
        }

        if (!applicationType) {
            const msg = 'Please select an application category.';
            setFieldError('#applicationType', '#err_applicationType', msg);
            errors.push(msg);
        }

        if (!qualification) {
            const msg = 'Please select your highest qualification.';
            setFieldError('#qualification', '#err_qualification', msg);
            errors.push(msg);
        }

        if (skillsCount === 0) {
            const msg = 'Select at least one area of interest or skill.';
            $('#skillsGroup').addClass('group-invalid');
            setFieldError(null, '#err_skills', msg);
            errors.push(msg);
        }

        if (bio.length < 20) {
            const msg = 'Statement of purpose must be at least 20 characters.';
            setFieldError('#bio', '#err_bio', msg);
            errors.push(msg);
        }

        if (!termsAccepted) {
            const msg = 'You must confirm the declaration before submitting.';
            setFieldError('#terms', '#err_terms', msg);
            errors.push(msg);
        }

        if (errors.length > 0) {
            showAlertBanner(errors);
            return false;
        }

        return true;
    }

    function showAlertBanner(messages) {
        $formAlertList.empty();
        $.each(messages, function (_, msg) {
            $formAlertList.append($('<li>').text(msg));
        });
        $formAlert.removeClass('hidden');
        $('html, body').animate({ scrollTop: $formAlert.offset().top - 20 }, 250);
    }

    function mapServerFieldErrors(fieldErrors) {
        const fieldMap = {
            full_name: ['#fullName', '#err_fullName'],
            email: ['#email', '#err_email'],
            phone: ['#phone', '#err_phone'],
            dob: ['#dob', '#err_dob'],
            gender: [null, '#err_gender', '#genderGroup'],
            address: ['#address', '#err_address'],
            city: ['#city', '#err_city'],
            state: ['#state', '#err_state'],
            postal_code: ['#postalCode', '#err_postalCode'],
            country: ['#country', '#err_country'],
            contact_method: [null, '#err_contactMethod', '#contactMethodGroup'],
            application_type: ['#applicationType', '#err_applicationType'],
            qualification: ['#qualification', '#err_qualification'],
            organization: ['#organization', '#err_organization'],
            skills: [null, '#err_skills', '#skillsGroup'],
            bio: ['#bio', '#err_bio'],
            terms: ['#terms', '#err_terms']
        };

        const bannerMessages = [];
        $.each(fieldErrors, function (fieldKey, msg) {
            bannerMessages.push(msg);
            const target = fieldMap[fieldKey];
            if (target) {
                setFieldError(target[0], target[1], msg);
                if (target[2]) {
                    $(target[2]).addClass('group-invalid');
                }
            }
        });

        if (bannerMessages.length > 0) {
            showAlertBanner(bannerMessages);
        }
    }

    function renderFormattedSummary(data) {
        $('#res_refId').text(data.reference_id);
        $('#res_submittedAt').text(data.submitted_at);
        $('#res_fullName').text(data.full_name);
        $('#res_email').text(data.email);
        $('#res_phone').text(data.phone);
        $('#res_dob').text(data.dob_formatted + ' (Age ' + data.age + ')');
        $('#res_gender').text(data.gender);
        $('#res_address').text(data.address);
        $('#res_cityState').text(data.city + ', ' + data.state);
        $('#res_postalCode').text(data.postal_code);
        $('#res_country').text(data.country);
        $('#res_contactMethod').text(data.contact_method);
        $('#res_applicationType').text(data.application_type);
        $('#res_qualification').text(data.qualification);
        $('#res_organization').text(data.organization || 'Not specified');
        $('#res_bio').text(data.bio);

        const $skillsContainer = $('#res_skills').empty();
        $.each(data.skills, function (_, skill) {
            $skillsContainer.append($('<span>').addClass('tag-pill').text(skill));
        });

        $formSection.addClass('hidden');
        $formAlert.addClass('hidden');
        $resultSection.hide().removeClass('hidden').fadeIn(250);
        $('html, body').animate({ scrollTop: 0 }, 250);
    }

    function setLoading(isLoading) {
        $submitBtn.prop('disabled', isLoading);
        $btnText.text(isLoading ? 'Submitting...' : 'Submit Application');
        $btnSpinner.toggleClass('hidden', !isLoading);
    }

    // Clear individual field error when user edits it
    $form.on('input change', 'input, select, textarea', function () {
        const $el = $(this);
        $el.removeClass('is-invalid');
        const id = $el.attr('id');
        if (id) {
            $('#err_' + id).text('');
        }
        const name = $el.attr('name');
        if (name === 'gender') {
            $('#genderGroup').removeClass('group-invalid');
            $('#err_gender').text('');
        } else if (name === 'contact_method') {
            $('#contactMethodGroup').removeClass('group-invalid');
            $('#err_contactMethod').text('');
        } else if (name === 'skills[]') {
            $('#skillsGroup').removeClass('group-invalid');
            $('#err_skills').text('');
        }
    });

    $form.on('reset', function () {
        setTimeout(function () {
            clearErrors();
            updateBioCounter();
        }, 0);
    });

    $form.on('submit', function (e) {
        e.preventDefault();

        if (!validateClientSide()) {
            return;
        }

        setLoading(true);

        $.ajax({
            url: $form.attr('action'),
            method: 'POST',
            data: $form.serialize(),
            dataType: 'json',
            headers: {
                'Accept': 'application/json'
            }
        })
            .done(function (response) {
                if (response && response.success && response.data) {
                    renderFormattedSummary(response.data);
                } else {
                    showAlertBanner(['Unexpected response received from the server. Please try again.']);
                }
            })
            .fail(function (xhr) {
                if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                    mapServerFieldErrors(xhr.responseJSON.errors);
                    return;
                }

                let message = 'Unable to submit the form to the PHP server. Ensure the app is running on a PHP-enabled host.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    message = xhr.responseJSON.message;
                }
                showAlertBanner([message]);
            })
            .always(function () {
                setLoading(false);
            });
    });

    $('#printBtn').on('click', function () {
        window.print();
    });

    $('#newApplicationBtn').on('click', function () {
        $form[0].reset();
        clearErrors();
        updateBioCounter();
        $resultSection.addClass('hidden');
        $formSection.hide().removeClass('hidden').fadeIn(220);
        $('html, body').animate({ scrollTop: 0 }, 220);
    });
});



import * as Repository from './repository';
import Ajax from 'core/ajax';
import Config from 'core/config';
import Log from 'core/log';
import ModalFactory from 'core/modal_factory';
import ModalEvents from 'core/modal_events';
import Templates from 'core/templates';
import {get_string as getString} from 'core/str';

/**
 * Validates if a phone number starts with 6 and is exactly 9 digits long.
 * @param {string} phoneNumber - The phone number to validate.
 * @returns {boolean} - True if valid, false otherwise.
 */
const isValidPhoneNumber = (phoneNumber) => {
    const pattern = /^6\d{8}$/;
    return pattern.test(phoneNumber);
};


/**
 * Creates and shows a modal that contains a placeholder.
 *
 * @returns {Promise<Modal>}
 */
const showModalWithPlaceholder = async() => {
    const modal = await ModalFactory.create({
        body: await Templates.render('paygw_mesombe/placeholder', {})
    });
    modal.show();
    return modal;
};

/**
 * Process the payment.
 *
 * @param {string} component Name of the component that the itemId belongs to
 * @param {string} paymentArea The area of the component that the itemId belongs to
 * @param {number} itemId An internal identifier that is used by the component
 * @param {string} description Description of the payment
 * @returns {Promise<string>}
 */
export const process = (component, paymentArea, itemId, description) => {
    return Promise.all([
        showModalWithPlaceholder(),
        Repository.getConfigForJs(component, paymentArea, itemId),
    ])
    .then(([modal, mtnConfig]) => {
        modal.setTitle(getString('pluginname', 'paygw_mesombe'));
        console.log(description);  // eslint-disable-line              
        const userCountry = modal.getRoot().find('#mtn-country');
        userCountry.append('<h4>' + mtnConfig.usercountry + '</h4>');
        const extraDiv = modal.getRoot().find('#mtn-extra');
        extraDiv.append('<h4>' + mtnConfig.cost + ' ' + mtnConfig.currency + '</h4>');
        modal.getRoot().on(ModalEvents.hidden, () => {
            // Destroy when hidden.
            console.log('Destroy modal');  // eslint-disable-line
            modal.destroy();
        });
        return Promise.all([modal, mtnConfig]);
    })
    .then(([modal, mtnConfig]) => {
        var cancelButton = modal.getRoot().find('#mtn-cancel');
        cancelButton.on('click', function() {
            modal.destroy();
        });
        var payButton = modal.getRoot().find('#mtn-pay');
        payButton.removeAttr('disabled');
        payButton.on('click', function(e) {
            e.preventDefault();
            var enteredPhone = modal.getRoot().find('#mtn-phone-input').val();
            if (!isValidPhoneNumber(enteredPhone)) {
                var alertError = modal.getRoot().find('#number-error');
                alertError.removeClass('d-none');
                getString('invalidnumber', 'paygw_mesombe').then(function(localizedString) {
                    alertError.find('p').text(localizedString);
                });
                return;
            }

            modal.setBody(Templates.render('paygw_mesombe/busy', {
                "sesskey": Config.sesskey,
                "phone": enteredPhone,
                "country": mtnConfig.country,
                "component": component,
                "paymentarea": paymentArea,
                "transactionid": '',
                "itemid": itemId,
                "description": description,
                "reference": mtnConfig.reference,
            }));
            cancelButton = modal.getRoot().find('#mtn-cancel');
            cancelButton.on('click', function() {
                e.preventDefault();
                modal.destroy();
            });
            payButton = modal.getRoot().find('#mtn-pay');
            payButton.on('click', function() {
                modal.destroy();
            });
            payButton.attr('disabled','');
            Promise.all([
                Repository.transactionStart(component, paymentArea, itemId, enteredPhone),
            ])
            .then(([mtnPay]) => {
                const transId = mtnPay.transactionid;
                console.log('Mesombe payment process started');  // eslint-disable-line
                console.log('Reference id: ' + transId);  // eslint-disable-line
                console.log("Transaction Message: " + mtnPay.message); // eslint-disable-line
                var arrayints = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10];
                var interval = mtnConfig.timeout;
                var cont = true;
                const b = '</div>';
                arrayints.forEach(function(el, index) {
                    setTimeout(function() {
                        if (cont == true) {
                            var progressDiv = modal.getRoot().find('#mtn-progress_bar');
                            progressDiv.attr('value', el * 10);
                            if (mtnPay.reference != '') {
                                Ajax.call([{
                                    methodname: "paygw_mesombe_transaction_complete",
                                    args: {
                                        component,
                                        paymentarea: paymentArea,
                                        itemid: itemId,
                                        reference: transId,
                                        paymentid: mtnPay.paymentid,

                                    },
                                    done: function(mtnPing) {
                                        modal.setFooter(el + '/10 ' + mtnPing.message);
                                        console.log(el + '/10 ' + mtnPing.message);  // eslint-disable-line
                                        var spinnerDiv = modal.getRoot().find('#mtn-spinner');
                                        if (mtnPing.success) {
                                            if (mtnPing.message == 'SUCCESSFUL') {
                                                cont = false;
                                                modal.setBody(getString('pay_complete', 'paygw_mesombe'));
                                            }
                                        } else {
                                            cont = false;
                                            const a = '<br/><div class="p-3 mb-2 bg-danger text-white font-weight-bold">';
                                            var outDiv = modal.getRoot().find('#mtn-out');
                                            outDiv.append(a + mtnPing.message + b);
                                            spinnerDiv.attr('style', 'display: none;');
                                            return;
                                        }
                                    },
                                    fail: function(e) {
                                        console.log(getString('failed', 'paygw_mesombe'));  // eslint-disable-line
                                        Log.debug(e);
                                    }
                                }]);
                                if (el > 9) {
                                    modal.destroy();
                                }
                            }
                        }
                    }, index * interval);
                });
                return new Promise(() => null);
            }).catch(function(error) {
                modal.setBody(getString('unable', 'paygw_mesombe'));
                console.log('Unable to connect to Provider',error);  // eslint-disable-line
            });
        });
        return new Promise(() => null);
    }).catch(e => {
        Log.debug('Global error.');
        Log.debug(e);
        return Promise.reject(e.message);
    });
};

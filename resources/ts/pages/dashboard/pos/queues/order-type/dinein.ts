import { OrderType } from '~/interfaces/order-type';
import { Popup } from '~/libraries/popup';
import NsPosDineinTablePopup from '~/popups/ns-pos-dinein-table-popup.vue';
import { StatusResponse } from '~/status-response';

declare const POS;

export default {
    identifier: 'handle.dinein-order',
    promise: ( selectedType: OrderType ) => new Promise<StatusResponse>( ( resolve, reject ) => {
        if ( selectedType?.identifier !== 'dinein' ) {
            return resolve({
                status: 'success',
                message: 'Proceed',
            });
        }

        const order = POS.order.getValue();

        return Popup.show( NsPosDineinTablePopup, {
            title: order.title || '',
            resolve,
            reject,
        });
    })
}

export const getDashboardDate = () => {
    if ( window[ 'karlabsDashboardDate' ] ) {
        return window[ 'karlabsDashboardDate' ];
    }

    const date = new Date();
    const year = date.getFullYear();
    const month = String( date.getMonth() + 1 ).padStart( 2, '0' );
    const day = String( date.getDate() ).padStart( 2, '0' );

    return `${ year }-${ month }-${ day }`;
};

export const withDashboardDate = ( path: string, date = getDashboardDate() ) => {
    const separator = path.includes( '?' ) ? '&' : '?';
    return `${ path }${ separator }date=${ encodeURIComponent( date ) }`;
};

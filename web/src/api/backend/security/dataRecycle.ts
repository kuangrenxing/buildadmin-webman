import createAxios from '/@/utils/axios'

export const url = '/admin/security/dataRecycle/'

export function add() {
    return createAxios({
        url: url + 'add',
        method: 'get',
    })
}

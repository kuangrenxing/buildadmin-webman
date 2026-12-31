import createAxios from '/@/utils/axios'

export function getAdminRules() {
    return createAxios({
        url: '/admin/auth/rule/index',
        method: 'get',
    })
}

import createAxios from '/@/utils/axios'

export function getUserRules() {
    return createAxios({
        url: '/admin/user/rule/index',
        method: 'get',
    })
}

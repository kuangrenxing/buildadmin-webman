<?php

namespace app\common\library;

/**
 * 雪花ID生成类
 *
 * Webman 常驻内存下每个 worker 都是独立进程，机器号必须按进程区分，
 * 否则同一毫秒内多个 worker 会从相同的序列号开始生成重复 ID。
 */
class SnowFlake
{
    /**
     * 起始时间戳
     * @var int
     */
    private const EPOCH = 1672502400000;

    /**
     * @var int
     */
    private const max41bit = 1099511627775;

    /**
     * 12bit 序列号上限
     */
    private const MAX_SEQUENCE = 4095;

    /**
     * 机器节点 10bit（null 表示按当前进程自动分配）
     * @var int|null
     */
    protected static ?int $machineId = null;

    /**
     * 序列号
     * @var int
     */
    protected static int $count = 0;

    /**
     * 最后一次生成ID的时间偏移量
     * @var int
     */
    protected static int $last = 0;

    /**
     * 设置机器节点
     * @param int $mId 机器节点id（0~1023）
     * @return void
     */
    public static function setMachineId(int $mId): void
    {
        self::$machineId = $mId & 0x3ff;
    }

    /**
     * 生成雪花ID
     * @return int
     */
    public static function generateParticle(): int
    {
        $machineId = self::resolveMachineId();

        while (true) {
            // 当前时间 42bit
            $time = (int)floor(microtime(true) * 1000) - self::EPOCH;

            // 时钟回拨或同一毫秒序列号耗尽时等待下一毫秒
            if ($time < self::$last || ($time === self::$last && self::$count >= self::MAX_SEQUENCE)) {
                usleep(1000);
                continue;
            }

            self::$count = ($time === self::$last) ? self::$count + 1 : 0;
            self::$last  = $time;

            // 起始时间戳加上时间偏移量并转为二进制
            $base = decbin(self::max41bit + $time);
            // 追加节点机器id（10bit）
            $base .= str_pad(decbin($machineId), 10, '0', STR_PAD_LEFT);
            // 追加序列号（12bit）
            $base .= str_pad(decbin(self::$count), 12, '0', STR_PAD_LEFT);

            return bindec($base);
        }
    }

    /**
     * 按当前 worker / 进程自动分配 10bit 机器号（worker 启动后固定，不随请求变化）
     */
    protected static function resolveMachineId(): int
    {
        if (self::$machineId !== null) {
            return self::$machineId;
        }

        // Webman 的 worker 无论 Linux fork 还是 Windows 独立进程，PID 都互不相同；
        // 叠加主机名偏移，使不同服务器即使 PID 相同也能区分节点
        $hostOffset = crc32(gethostname() ?: 'webman') & 0x3ff;

        return self::$machineId = (getmypid() + $hostOffset) & 0x3ff;
    }
}

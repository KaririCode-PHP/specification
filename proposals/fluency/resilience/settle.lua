-- Compare both ownership and delivery count before settling. Never copy payloads.
local pending = redis.call('XPENDING', KEYS[1], ARGV[1], ARGV[2], ARGV[2], 1)
if #pending ~= 1 or pending[1][2] ~= ARGV[3] or pending[1][4] ~= tonumber(ARGV[4]) then
    return 0
end
local status = ARGV[5]
if status == 'invalid' or status == 'malformed' or status == 'oversize' or status == 'conflict' then
    redis.call('XADD', KEYS[2], '*', 'source', ARGV[2], 'reason', status)
elseif status ~= 'paid' and status ~= 'replayed' then
    return 0
end
return redis.call('XACK', KEYS[1], ARGV[1], ARGV[2])

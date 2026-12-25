<?php

declare(strict_types=1);

namespace FarazSms\Laravel\Enums;

enum SmsType: string
{
    case Otp = 'otp';
    case Pattern = 'pattern';
    case Simple = 'simple';
    case SimpleFile = 'simple_file';
    case Keywords = 'keywords';
    case PeerToPeer = 'peer_to_peer';
    case PeerToPeerFile = 'peer_to_peer_file';
    case Bank = 'bank';
    case Bulk = 'bulk';
    case Sample = 'sample';
    case Voice = 'voice';
    case VoiceOtp = 'voice_otp';
}

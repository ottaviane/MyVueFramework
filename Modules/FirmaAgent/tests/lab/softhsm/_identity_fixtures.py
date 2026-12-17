"""Casi patologici fittizi 4B, solo nel token A del laboratorio riconosciuto."""

def create(lab, lib, data, pins):
    from _worker import labels, token_map, keypair, find, public_der, certificate
    from lab import LabError, pins_valid
    from pkcs11 import Attribute as A, ObjectClass as O, KeyType, MechanismFlag
    from pkcs11.util.x509 import decode_x509_certificate
    pins_valid(pins.get('user_pin'))
    token = token_map(lib, data)[labels(data)[0]]
    skipped = []
    with token.open(rw=True, user_pin=pins['user_pin']) as session:
        ca = find(session, O.PRIVATE_KEY, b'\x01')
        if ca is None: raise LabError('LAB_NOT_INITIALIZED')
        def store(identifier, public, name, private=False):
            der = certificate(public_der(public), ca, data=data, identifier=b'4B' + identifier,
                              common_name='FIRMAAGENT TEST 4B ' + name)
            session.create_object({**decode_x509_certificate(der), A.ID: identifier, A.LABEL: 'FIRMAAGENT TEST 4B ' + name,
                                   A.TOKEN: True, A.PRIVATE: private})
        if not find(session, O.CERTIFICATE, b'\x40'):
            public, private = keypair(session, b'\x40', 'FIRMAAGENT TEST DUPLICATE ID A')
            session.generate_keypair(KeyType.RSA, 2048, id=b'\x40', label='FIRMAAGENT TEST DUPLICATE ID B', store=True,
                capabilities=MechanismFlag.SIGN | MechanismFlag.VERIFY,
                private_template={A.SENSITIVE: True, A.EXTRACTABLE: False, A.PRIVATE: True})
            store(b'\x40', public, 'DUPLICATE ID')
        if not find(session, O.CERTIFICATE, b'\x51'):
            public, private = keypair(session, b'\x50', 'FIRMAAGENT TEST DIFFERENT ID')
            store(b'\x51', public, 'DIFFERENT ID')
        if not find(session, O.CERTIFICATE, b'\x60'):
            keypair(session, b'\x60', 'FIRMAAGENT TEST WRONG KEY')
            public, private = keypair(session, b'\x61', 'FIRMAAGENT TEST ACTUAL OTHER KEY')
            store(b'\x60', public, 'MISMATCH')
        if not find(session, O.CERTIFICATE, b'\x70'):
            public, private = session.generate_keypair(KeyType.RSA, 2048, id=b'\x70', label='FIRMAAGENT TEST NO SIGN', store=True,
                capabilities=MechanismFlag.ENCRYPT | MechanismFlag.DECRYPT,
                private_template={A.SENSITIVE: True, A.EXTRACTABLE: False, A.PRIVATE: True, A.SIGN: False})
            store(b'\x70', public, 'NO SIGN')
        if not find(session, O.CERTIFICATE, b'\x80'):
            try:
                session.create_object({A.CLASS: O.CERTIFICATE, A.CERTIFICATE_TYPE: __import__('pkcs11').CertificateType.X_509,
                    A.SUBJECT: b'\x30\x00', A.ID: b'\x80', A.LABEL: 'FIRMAAGENT TEST MALFORMED',
                    A.VALUE: b'FIRMAAGENT TEST INVALID DER', A.TOKEN: True, A.PRIVATE: False})
            except Exception: skipped.append('MALFORMED_OBJECT_REJECTED_BY_MODULE')
        if not find(session, O.CERTIFICATE, b'\x90'):
            public, private = keypair(session, b'\x90', 'FIRMAAGENT TEST PRIVATE CERT')
            store(b'\x90', public, 'PRIVATE CERT', private=True)
        copies = list(session.get_objects({A.CLASS: O.CERTIFICATE, A.ID: b'\x91'}))
        if not copies:
            public, private = keypair(session, b'\x91', 'FIRMAAGENT TEST CERT COPIES')
            store(b'\x91', public, 'CERT COPIES'); store(b'\x91', public, 'CERT COPIES')
        elif len(copies) != 2: raise LabError('LAB_UNSAFE')
        if not find(session, O.CERTIFICATE, b'\x93'):
            public, private = keypair(session, b'\x92', 'FIRMAAGENT TEST EC FOR MISMATCH', ec=True)
            keypair(session, b'\x93', 'FIRMAAGENT TEST RSA WRONG TYPE')
            store(b'\x93', public, 'INCOMPATIBLE TYPE')
        if not find(session, O.CERTIFICATE, b'\x96'):
            keypair(session, b'\x96', 'FIRMAAGENT TEST WRONG EC KEY', ec=True)
            public, private = keypair(session, b'\x97', 'FIRMAAGENT TEST ACTUAL OTHER EC', ec=True)
            store(b'\x96', public, 'CHALLENGE MISMATCH')
        return {'ok': True, 'code': 'OK', 'purpose': 'FIRMAAGENT TEST ONLY 4B', 'skipped': skipped,
                'certificates_in_token_a':len(list(session.get_objects({A.CLASS: O.CERTIFICATE}))),
                'private_keys_in_token_a':len(list(session.get_objects({A.CLASS: O.PRIVATE_KEY})))}

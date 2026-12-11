/* MyVueFramework PDF entry 0.1.0, 2026-12-08. NO setuid; build per HOST.
 * Solo --check, --cleanup, --render UUID; ambiente minimo e descriptor chiusi.
 */
#define _GNU_SOURCE
#include <unistd.h>
#include <sys/syscall.h>
#include <sys/resource.h>
#include <linux/capability.h>
#include <fcntl.h>
#include <string.h>
#include <ctype.h>
#include <stdio.h>
#ifndef MYVUE_APP
#error MYVUE_APP required
#endif
#ifndef MYVUE_LAUNCHER
#error MYVUE_LAUNCHER required
#endif
#ifndef MYVUE_PYTHON
#define MYVUE_PYTHON "/usr/bin/python3.12"
#endif
static int uuid(const char *s){if(strlen(s)!=36)return 0;for(int i=0;i<36;i++){if(i==8||i==13||i==18||i==23){if(s[i]!='-')return 0;}else if(!isdigit((unsigned char)s[i])&&!(s[i]>='a'&&s[i]<='f')&&!(s[i]>='A'&&s[i]<='F'))return 0;}return 1;}
int main(int argc,char **argv){
 if(getuid()==0||getuid()!=geteuid()||getgid()!=getegid()){fputs("identity-denied\n",stderr);return 77;}
 if(!((argc==2&&(!strcmp(argv[1],"--check")||!strcmp(argv[1],"--cleanup")))||(argc==3&&!strcmp(argv[1],"--render")&&uuid(argv[2])))){fputs("arguments-denied\n",stderr);return 64;}
 struct __user_cap_header_struct h={_LINUX_CAPABILITY_VERSION_3,0};struct __user_cap_data_struct caps[2]={{0}};
 if(syscall(SYS_capget,&h,caps)<0||caps[0].effective||caps[1].effective||caps[0].permitted||caps[1].permitted){fputs("capabilities-denied\n",stderr);return 77;}
 int fd=open("/dev/null",O_RDONLY|O_CLOEXEC);if(fd<0||dup2(fd,0)<0)return 70;if(fd>2)close(fd);
 /* Nessun socket/descriptor Laravel passa all'interprete. */
 if(syscall(SYS_close_range,3,~0U,0)<0){fputs("close-range-required\n",stderr);return 70;}
 char *args[]={MYVUE_PYTHON,"-I","-S",MYVUE_LAUNCHER,"--app",MYVUE_APP,argv[1],argc==3?argv[2]:NULL,NULL};
 char *env[]={"PATH=/usr/bin:/bin","LANG=C.UTF-8","PYTHONDONTWRITEBYTECODE=1",NULL};
 execve(MYVUE_PYTHON,args,env);fputs("launcher-unavailable\n",stderr);return 70;
}
